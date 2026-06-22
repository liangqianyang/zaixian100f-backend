<?php

declare(strict_types=1);

namespace Modules\Common\Domain\Repositories;

use Modules\Common\Domain\Entities\Config;
use Modules\Common\Domain\ValueObjects\ConfigEnv;

/**
 * 配置仓储接口。
 *
 * 加解密由实现层(Infrastructure)负责，对外只交换明文 Config。
 */
interface ConfigRepositoryInterface
{
    /**
     * 按业务键精确查找（单环境，不含回退）。
     */
    public function findByKey(ConfigEnv $env, string $group, string $key): ?Config;

    /**
     * 某环境某分组的全部配置。
     *
     * @return Config[]
     */
    public function findByGroup(ConfigEnv $env, string $group): array;

    /**
     * 业务键是否已存在。
     */
    public function exists(ConfigEnv $env, string $group, string $key): bool;

    /** 按主键查找；不存在返回 null。 */
    public function findById(int $id): ?Config;

    /** 新增或更新（有 id 则更新，无则新增），按 isSecret 加密后落库。 */
    public function save(Config $config): Config;

    /** 按主键删除，返回是否实际删除成功。 */
    public function delete(int $id): bool;

    /**
     * 分页查询。
     *
     * @param  array<string, mixed>  $filters
     * @return array{data: Config[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array;

    /**
     * 所有已使用的分组标签。
     *
     * @return string[]
     */
    public function allGroups(): array;
}
