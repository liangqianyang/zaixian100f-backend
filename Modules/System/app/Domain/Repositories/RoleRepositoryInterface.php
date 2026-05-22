<?php

declare(strict_types=1);

namespace Modules\System\Domain\Repositories;

use Modules\System\Domain\Entities\Role;

/**
 * 角色仓储接口
 */
interface RoleRepositoryInterface
{
    /**
     * 根据ID查找角色
     */
    public function findById(int $id): ?Role;

    /**
     * 根据ID列表查找角色
     *
     * @param  array<int>  $ids
     * @return Role[]
     */
    public function findByIds(array $ids): array;

    /**
     * 保存角色
     */
    public function save(Role $role): Role;

    /**
     * 删除角色
     */
    public function delete(int $id): bool;

    /**
     * 分页查询角色列表
     *
     * @param  array<string, mixed>  $filters
     * @return array{data: Role[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array;

    /**
     * 获取所有启用的角色
     *
     * @return Role[]
     */
    public function findAllEnabled(): array;

    /**
     * 为角色分配权限
     *
     * @param  array<int>  $permissionIds
     */
    public function assignPermissions(int $roleId, array $permissionIds): void;

    /**
     * 获取角色的权限ID列表
     *
     * @return array<int>
     */
    public function getPermissionIds(int $roleId): array;

    /**
     * 批量获取多个角色的权限ID列表
     *
     * @param  array<int>  $roleIds
     * @return array<int>
     */
    public function getPermissionIdsByRoleIds(array $roleIds): array;
}
