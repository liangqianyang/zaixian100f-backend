<?php

declare(strict_types=1);

namespace Modules\System\Domain\Repositories;

use Modules\System\Domain\Entities\Permission;

/**
 * 权限仓储接口
 */
interface PermissionRepositoryInterface
{
    /**
     * 根据ID查找权限
     */
    public function findById(int $id): ?Permission;

    /**
     * 根据权限编码查找权限
     */
    public function findByCode(string $code): ?Permission;

    /**
     * 根据ID列表查找权限
     *
     * @param  array<int>  $ids
     * @return Permission[]
     */
    public function findByIds(array $ids): array;

    /**
     * 根据菜单ID查找权限
     *
     * @return Permission[]
     */
    public function findByMenuId(int $menuId): array;

    /**
     * 保存权限
     */
    public function save(Permission $permission): Permission;

    /**
     * 批量保存权限
     *
     * @param  Permission[]  $permissions
     */
    public function saveMany(array $permissions): void;

    /**
     * 删除权限
     */
    public function delete(int $id): bool;

    /**
     * 分页查询权限列表
     *
     * @param  array<string, mixed>  $filters
     * @return array{data: Permission[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array;

    /**
     * 获取所有启用的权限
     *
     * @return Permission[]
     */
    public function findAllEnabled(): array;

    /**
     * 根据权限编码列表查找启用权限
     *
     * @param  string[]  $codes
     * @return Permission[]
     */
    public function findEnabledByCodes(array $codes): array;

    /**
     * 检查权限编码是否存在
     */
    public function existsByCode(string $code, ?int $excludeId = null): bool;

    /**
     * 根据路径和方法查找权限
     */
    public function findByPathAndMethod(string $path, string $method): ?Permission;
}
