<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Authorization;

use Modules\System\Application\Ports\Outbound\PolicySynchronizerInterface;

/**
 * Casbin 授权策略同步器
 */
readonly class CasbinPolicySynchronizer implements PolicySynchronizerInterface
{
    public function __construct(private CasbinManager $casbinManager) {}

    public function syncUserRoles(int $userId, array $roleIds): void
    {
        $user = 'user_'.$userId;
        $currentRoles = $this->casbinManager->getRolesForUser($user);
        $desiredRoles = array_values(array_unique(array_map(
            fn (int|string $roleId): string => 'role_'.(int) $roleId,
            $roleIds
        )));

        foreach (array_diff($currentRoles, $desiredRoles) as $role) {
            $this->casbinManager->removeRoleForUser($user, $role);
        }

        foreach (array_diff($desiredRoles, $currentRoles) as $role) {
            $this->casbinManager->addRoleForUser($user, $role);
        }
    }

    public function clearUserRoles(int $userId): void
    {
        $user = 'user_'.$userId;
        foreach ($this->casbinManager->getRolesForUser($user) as $role) {
            $this->casbinManager->removeRoleForUser($user, $role);
        }
    }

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
