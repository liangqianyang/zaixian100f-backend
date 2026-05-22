<?php

declare(strict_types=1);

namespace Modules\System\Application\Ports\Outbound;

/**
 * 授权策略同步器
 */
interface PolicySynchronizerInterface
{
    /**
     * 同步用户的角色策略
     *
     * @param  array<int>  $roleIds
     */
    public function syncUserRoles(int $userId, array $roleIds): void;

    /**
     * 清除用户的角色策略
     */
    public function clearUserRoles(int $userId): void;

    /**
     * 同步角色的权限策略
     *
     * @param  array<int>  $permissionIds
     */
    public function syncRolePermissions(int $roleId, array $permissionIds): void;

    /**
     * 清除角色的权限策略
     */
    public function clearRolePermissions(int $roleId): void;
}
