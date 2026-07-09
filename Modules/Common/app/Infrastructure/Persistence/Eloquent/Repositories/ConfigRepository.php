<?php

declare(strict_types=1);

namespace Modules\Common\Infrastructure\Persistence\Eloquent\Repositories;

use DateTimeImmutable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Modules\Common\Domain\Entities\Config;
use Modules\Common\Domain\Repositories\ConfigRepositoryInterface;
use Modules\Common\Domain\ValueObjects\ConfigEnv;
use Modules\Common\Domain\ValueObjects\ConfigId;
use Modules\Common\Domain\ValueObjects\ConfigType;
use Modules\Common\Infrastructure\Persistence\Eloquent\Models\ConfigModel;
use Shared\Domain\Exceptions\BusinessException;

/**
 * 配置仓储实现。
 *
 * 加解密只在本层发生：save 时按 isSecret 加密，load 时按 isSecret 解密，
 * 对外（Domain/Application）始终交换明文 Config。
 */
class ConfigRepository implements ConfigRepositoryInterface
{
    /** 按业务键(env.group.key)精确查找单条；解密后返回明文实体。 */
    public function findByKey(ConfigEnv $env, string $group, string $key): ?Config
    {
        $model = $this->query($env, $group, $key)->first();

        return $model ? $this->toEntity($model) : null;
    }

    /** 取某环境某分组的全部配置，按 id 升序。 */
    public function findByGroup(ConfigEnv $env, string $group): array
    {
        $models = ConfigModel::where('env', $env->value)
            ->where('group', $group)
            ->orderBy('id')
            ->get();

        return $models->map(fn ($model) => $this->toEntity($model))->all();
    }

    /** 业务键是否已存在。 */
    public function exists(ConfigEnv $env, string $group, string $key): bool
    {
        return $this->query($env, $group, $key)->exists();
    }

    /** 按主键查找并解密为实体；不存在返回 null。 */
    public function findById(int $id): ?Config
    {
        $model = ConfigModel::find($id);

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * 新增或更新。敏感项 value 在此处加密后再落库。
     * 有 id 走更新：影响行数为 0 且记录已不存在时抛 EntityNotFoundException。
     * 无 id 走新增：回填自增主键到实体。
     */
    public function save(Config $config): Config
    {
        $data = [
            'env' => $config->getEnv()->value,
            'group' => $config->getGroup(),
            'key' => $config->getKey(),
            // 仅敏感项加密落库，其余原样存储
            'value' => $config->isSecret()
                ? Crypt::encryptString($config->getValue())
                : $config->getValue(),
            'is_secret' => $config->isSecret(),
            'type' => $config->getType()->value,
            'description' => $config->getDescription(),
        ];

        if ($config->getId() !== null) {
            $id = $config->getId()->getValue();
            $affected = ConfigModel::query()->whereKey($id)->update($data);
            // 更新 0 行：若记录本就不存在，视为保存失败
            if ($affected === 0 && ! ConfigModel::query()->whereKey($id)->exists()) {
                throw BusinessException::notFound('配置不存在，保存失败');
            }
        } else {
            $model = ConfigModel::create($data);
            $config->setId(new ConfigId((int) $model->id));
        }

        return $config;
    }

    /** 按主键删除，返回是否实际删除成功。 */
    public function delete(int $id): bool
    {
        return ConfigModel::destroy($id) > 0;
    }

    /**
     * 按过滤条件分页查询：group 精确、env 精确、key 模糊。
     *
     * @param  array<string, mixed>  $filters
     * @return array{data: array<Config>, total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $query = ConfigModel::query();

        if (isset($filters['group'])) {
            $query->where('group', $filters['group']);
        }
        if (isset($filters['env'])) {
            $query->where('env', $filters['env']);
        }
        // key 支持模糊匹配
        if (isset($filters['key'])) {
            $query->where('key', 'like', '%'.$filters['key'].'%');
        }

        $total = $query->count();
        $models = $query->orderBy('group')
            ->orderBy('id', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $data = $models->map(fn ($model) => $this->toEntity($model))->all();

        return ['data' => $data, 'total' => $total];
    }

    /** 取所有已使用的分组标签，按名称升序去重。 */
    public function allGroups(): array
    {
        return ConfigModel::query()
            ->select('group')
            ->distinct()
            ->orderBy('group')
            ->pluck('group')
            ->all();
    }

    /** 按 env.group.key 三元业务键构造查询构造器。 */
    private function query(ConfigEnv $env, string $group, string $key)
    {
        return ConfigModel::where('env', $env->value)
            ->where('group', $group)
            ->where('key', $key);
    }

    /**
     * Eloquent 模型 → 领域实体；解密敏感 value，回填 id 与时间戳。
     */
    private function toEntity(ConfigModel $model): Config
    {
        $config = new Config(
            ConfigEnv::from($model->env),
            $model->group,
            $model->key,
            $this->resolveValue($model),
            $model->is_secret,
            ConfigType::from($model->type),
            $model->description,
        );

        $config->setId(new ConfigId((int) $model->id));
        $config->setCreatedAt(new DateTimeImmutable($model->created_at->toDateTimeString()));
        $config->setUpdatedAt(new DateTimeImmutable($model->updated_at->toDateTimeString()));

        return $config;
    }

    /**
     * 敏感项解密；解密失败返回空串并记日志，避免单条坏数据拖垮整组读取。
     */
    private function resolveValue(ConfigModel $model): string
    {
        if (! $model->is_secret) {
            return (string) $model->value;
        }

        try {
            return Crypt::decryptString((string) $model->value);
        } catch (DecryptException $e) {
            Log::error('配置解密失败，请检查 APP_KEY 或重置该配置', [
                'group' => $model->group,
                'key' => $model->key,
                'env' => $model->env,
            ]);

            return '';
        }
    }
}
