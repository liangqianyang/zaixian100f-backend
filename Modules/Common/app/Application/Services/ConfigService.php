<?php

declare(strict_types=1);

namespace Modules\Common\Application\Services;

use Illuminate\Contracts\Cache\Repository as Cache;
use Modules\Common\Application\Commands\CreateConfigCommand;
use Modules\Common\Application\Commands\UpdateConfigCommand;
use Modules\Common\Application\Ports\Outbound\CurrentEnvProviderInterface;
use Modules\Common\Domain\Entities\Config;
use Modules\Common\Domain\Repositories\ConfigRepositoryInterface;
use Modules\Common\Domain\ValueObjects\ConfigEnv;
use Modules\Common\Domain\ValueObjects\ConfigType;
use Psr\SimpleCache\InvalidArgumentException;
use Shared\Domain\Exceptions\EntityNotFoundException;

/**
 * 配置应用服务：统一读取入口（环境回退 + 缓存）。
 *
 * 写入/删除时递增缓存版本号，旧版本缓存随 TTL 自然失效，
 * 不依赖 Cache tags，任意缓存驱动可用。
 */
class ConfigService
{
    private const string VERSION_KEY = 'config:version';

    private const int TTL = 3600;

    public function __construct(
        private readonly ConfigRepositoryInterface $repository,
        private readonly Cache $cache,
        private readonly CurrentEnvProviderInterface $envProvider,
    ) {}

    /**
     * 读取单个配置（环境回退 + 缓存）。未命中缓存时回源查询并写入；
     * 回源仍无则缓存负结果（防穿透），返回默认值。
     * set/forget 时递增版本号会使本键的负缓存一并失效。
     */
    public function get(string $group, string $key, mixed $default = null): mixed
    {
        $entry = $this->cache->get($this->itemKey($group, $key));

        if ($entry === null) {
            $config = $this->resolveWithFallback($group, $key);
            // 命中实体则缓存转型后的值；未命中则缓存负结果（防穿透）
            $entry = $config !== null
                ? ['v' => $config->getTypedValue()]
                : ['miss' => true];
            $this->cache->put($this->itemKey($group, $key), $entry, self::TTL);
        }

        return array_key_exists('miss', $entry) ? $default : $entry['v'];
    }

    /** 读取并强制转为 string，配置不存在时返回默认值。 */
    public function getString(string $group, string $key, ?string $default = null): ?string
    {
        $value = $this->get($group, $key, $default);

        return $value === null ? null : (string) $value;
    }

    /** 读取并强制转为 int，配置不存在时返回默认值。 */
    public function getInt(string $group, string $key, ?int $default = null): ?int
    {
        $value = $this->get($group, $key, $default);

        return $value === null ? null : (int) $value;
    }

    /** 读取并强制转为 bool，配置不存在时返回默认值。 */
    public function getBool(string $group, string $key, ?bool $default = null): ?bool
    {
        $value = $this->get($group, $key, $default);

        return $value === null ? null : (bool) $value;
    }

    /**
     * 取整组（common 在前、当前环境覆盖）。
     *
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException
     */
    public function getGroup(string $group): array
    {
        $entry = $this->cache->get($this->groupKey($group));

        if ($entry === null) {
            $entry = ['m' => $this->resolveGroupWithFallback($group)];
            $this->cache->put($this->groupKey($group), $entry, self::TTL);
        }

        return $entry['m'];
    }

    /**
     * 写入单个配置（编程式入口）。type 未传时按值自动推断，
     * env 未传时写当前环境。写入后递增缓存版本号使旧缓存失效。
     */
    public function set(
        string $group,
        string $key,
        mixed $value,
        bool $isSecret = false,
        ?ConfigType $type = null,
        ?ConfigEnv $env = null,
    ): void {
        $type ??= $this->inferType($value);

        $config = new Config(
            $env ?? $this->currentEnv(),
            $group,
            $key,
            $this->valueToString($value, $type),
            $isSecret,
            $type,
        );

        $this->repository->save($config);
        $this->bumpVersion();
    }

    /**
     * 后台新建配置。并发建同一业务键时由唯一约束兜底，转为「已存在」业务异常。
     *
     * @throws \Shared\Domain\Exceptions\DuplicateEntityException 业务键已存在
     */
    public function create(CreateConfigCommand $command): Config
    {
        $config = new Config(
            ConfigEnv::from($command->env),
            $command->group,
            $command->key,
            $command->value,
            $command->isSecret,
            $command->type !== null ? ConfigType::from($command->type) : null,
            $command->description,
        );

        try {
            $this->repository->save($config);
        } catch (\Illuminate\Database\QueryException $e) {
            // 唯一键(env,group,key)冲突 → 并发竞态，转业务异常（SQLSTATE 23000）
            if (($e->errorInfo[0] ?? null) === '23000') {
                throw \Shared\Domain\Exceptions\BusinessException::alreadyExists('该环境下的配置键已存在');
            }
            throw $e;
        }
        $this->bumpVersion();

        return $config;
    }

    /** 删除单个配置；env 未传时按当前环境。命中后递增缓存版本号。 */
    public function forget(string $group, string $key, ?ConfigEnv $env = null): void
    {
        $env ??= $this->currentEnv();
        $config = $this->repository->findByKey($env, $group, $key);

        if ($config?->getId() !== null) {
            $this->repository->delete($config->getId()->getValue());
            $this->bumpVersion();
        }
    }

    /**
     * 后台管理：分页（实时查询，不走缓存）。
     *
     * @param  array<string, mixed>  $filters
     * @return array{data: array<Config>, total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        return $this->repository->paginate($filters, $page, $perPage);
    }

    /** 按主键查找配置（直查仓储，不走缓存）。 */
    public function findById(int $id): ?Config
    {
        return $this->repository->findById($id);
    }

    /**
     * @return string[]
     */
    public function allGroups(): array
    {
        return $this->repository->allGroups();
    }

    /** 业务键(env.group.key)是否已存在。 */
    public function exists(ConfigEnv $env, string $group, string $key): bool
    {
        return $this->repository->exists($env, $group, $key);
    }

    /**
     * 更新配置。命令中为 null 的字段表示不修改。
     *
     * @throws EntityNotFoundException
     */
    public function update(int $id, UpdateConfigCommand $command): Config
    {
        $config = $this->repository->findById($id);
        if ($config === null) {
            throw \Shared\Domain\Exceptions\BusinessException::notFound('配置不存在');
        }

        // 仅应用命令中显式提供的字段（非 null）
        if ($command->value !== null) {
            $config->setValue($command->value);
        }
        if ($command->isSecret !== null) {
            $config->setIsSecret($command->isSecret);
        }
        if ($command->type !== null) {
            $config->setType(ConfigType::from($command->type));
        }
        if ($command->description !== null) {
            $config->setDescription($command->description);
        }

        $this->repository->save($config);
        $this->bumpVersion();

        return $config;
    }

    /** 删除配置；实际删除成功时递增缓存版本号。 */
    public function delete(int $id): bool
    {
        $deleted = $this->repository->delete($id);
        if ($deleted) {
            $this->bumpVersion();
        }

        return $deleted;
    }

    /**
     * 按回退顺序（当前环境 → Common）逐个查键，命中即返回。
     */
    private function resolveWithFallback(string $group, string $key): ?Config
    {
        foreach ($this->currentEnv()->fallbackChain() as $env) {
            $config = $this->repository->findByKey($env, $group, $key);
            if ($config !== null) {
                return $config;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveGroupWithFallback(string $group): array
    {
        $map = [];
        // common 在前填充，当前环境在后覆盖
        foreach (array_reverse($this->currentEnv()->fallbackChain()) as $env) {
            foreach ($this->repository->findByGroup($env, $group) as $config) {
                $map[$config->getKey()] = $config->getTypedValue();
            }
        }

        return $map;
    }

    /** 由 PHP 值类型推断存储类型（bool/int/array/json，否则按字符串）。 */
    private function inferType(mixed $value): ConfigType
    {
        return match (true) {
            is_bool($value) => ConfigType::Bool,
            is_int($value) => ConfigType::Int,
            is_array($value) => ConfigType::Json,
            default => ConfigType::String,
        };
    }

    /** 将值序列化为可存储字符串（按 type 反向编码）。 */
    private function valueToString(mixed $value, ConfigType $type): string
    {
        return match ($type) {
            ConfigType::Bool => $value ? '1' : '0',
            ConfigType::Int => (string) $value,
            ConfigType::Json => json_encode($value, JSON_UNESCAPED_UNICODE) ?: '',
            ConfigType::String => (string) $value,
        };
    }

    /** 当前运行环境作用域（由端口提供，Application 层不直接依赖框架 Facade）。 */
    private function currentEnv(): ConfigEnv
    {
        return $this->envProvider->current();
    }

    /** 当前缓存版本号（写入/删除时递增，旧版本键随 TTL 失效）。 */
    private function version(): int
    {
        return (int) $this->cache->get(self::VERSION_KEY, 0);
    }

    /** 递增缓存版本号，使所有带旧版本号的缓存键失效。 */
    private function bumpVersion(): void
    {
        $this->cache->increment(self::VERSION_KEY);
    }

    /** 单配置缓存键：含版本号与环境，保证写入失效后自然淘汰。 */
    private function itemKey(string $group, string $key): string
    {
        return 'config:'.$this->version().':'.$this->currentEnv()->value.':'.$group.':'.$key;
    }

    /** 分组缓存键：含版本号与环境。 */
    private function groupKey(string $group): string
    {
        return 'config:'.$this->version().':'.$this->currentEnv()->value.':group:'.$group;
    }
}
