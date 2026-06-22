<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Authorization;

use Modules\System\Application\Ports\Outbound\PolicySynchronizerInterface;

/**
 * Casbin 授权策略同步器
 */
readonly class CasbinPolicySynchronizer implements PolicySynchronizerInterface
{
    /** 注入 Casbin 管理器。 */
    public function __construct(private CasbinManager $casbinManager) {}

    /**
     * 同步用户角色策略：对比期望角色集合与现有角色集合，移除多余、补齐缺失。
     */
    public function syncUserRoles(int $userId, array $roleIds): void
    {
        $user = 'user_'.$userId;
        $currentRoles = $this->casbinManager->getRolesForUser($user);
        $desiredRoles = array_values(array_unique(array_map(
            fn (int|string $roleId): string => 'role_'.(int) $roleId,
            $roleIds
        )));

        // 移除期望集合之外的角色
        foreach (array_diff($currentRoles, $desiredRoles) as $role) {
            $this->casbinManager->removeRoleForUser($user, $role);
        }

        // 补齐缺失的角色
        foreach (array_diff($desiredRoles, $currentRoles) as $role) {
            $this->casbinManager->addRoleForUser($user, $role);
        }
    }

    /** 清除用户所有角色策略（删除用户时调用）。 */
    public function clearUserRoles(int $userId): void
    {
        $user = 'user_'.$userId;
        foreach ($this->casbinManager->getRolesForUser($user) as $role) {
            $this->casbinManager->removeRoleForUser($user, $role);
        }
    }

    /**
     * 同步角色权限策略：移除期望集合之外或动作非通配的策略，再补齐缺失权限。
     * 仅保留 permission_{id} + '*' 形态的策略，确保通配匹配语义一致。
     */
    public function syncRolePermissions(int $roleId, array $permissionIds): void
    {
        $roleName = 'role_'.$roleId;
        $currentPolicies = $this->casbinManager->getPermissionsForRole($roleName);
        $desiredPermissions = array_values(array_unique(array_map(
            fn (int|string $permissionId): string => 'permission_'.(int) $permissionId,
            $permissionIds
        )));
        $currentPermissions = [];

        foreach ($currentPolicies as $policy) {
            if (! isset($policy[1])) {
                continue;
            }

            $permission = $policy[1];
            $action = $policy[2] ?? '*';

            // 不在期望集合或动作非通配则移除，统一收敛为通配策略
            if (! in_array($permission, $desiredPermissions, true) || $action !== '*') {
                $this->casbinManager->removePermissionForRole($roleName, $permission, $action);

                continue;
            }

            $currentPermissions[] = $permission;
        }

        foreach (array_diff($desiredPermissions, $currentPermissions) as $permission) {
            $this->casbinManager->addPermissionForRole($roleName, $permission);
        }
    }

    /** 清除角色所有权限策略（删除角色时调用）。 */
    public function clearRolePermissions(int $roleId): void
    {
        $roleName = 'role_'.$roleId;
        foreach ($this->casbinManager->getPermissionsForRole($roleName) as $policy) {
            if (! isset($policy[1])) {
                continue;
            }

            $this->casbinManager->removePermissionForRole($roleName, $policy[1], $policy[2] ?? '*');
        }
    }
}
