<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Infrastructure\Authorization;

use Modules\System\Infrastructure\Authorization\CasbinManager;
use Modules\System\Infrastructure\Authorization\CasbinPolicySynchronizer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CasbinPolicySynchronizerTest extends TestCase
{
    private CasbinManager&MockObject $casbinManager;

    private CasbinPolicySynchronizer $synchronizer;

    protected function setUp(): void
    {
        $this->casbinManager = $this->createMock(CasbinManager::class);
        $this->synchronizer = new CasbinPolicySynchronizer($this->casbinManager);
    }

    public function test_sync_user_roles_clears_old_roles_and_adds_new_roles(): void
    {
        $addedRoles = [];

        $this->casbinManager->expects($this->once())
            ->method('getRolesForUser')
            ->with('user_1')
            ->willReturn(['role_old']);

        $this->casbinManager->expects($this->once())
            ->method('removeRoleForUser')
            ->with('user_1', 'role_old')
            ->willReturn(true);

        $this->casbinManager->expects($this->exactly(2))
            ->method('addRoleForUser')
            ->willReturnCallback(function (string $user, string $role) use (&$addedRoles): bool {
                $addedRoles[] = [$user, $role];

                return true;
            });

        $this->synchronizer->syncUserRoles(1, [2, 3, 2]);

        $this->assertSame([
            ['user_1', 'role_2'],
            ['user_1', 'role_3'],
        ], $addedRoles);
    }

    public function test_clear_user_roles_removes_existing_roles(): void
    {
        $removedRoles = [];

        $this->casbinManager->method('getRolesForUser')
            ->with('user_1')
            ->willReturn(['role_1', 'role_2']);

        $this->casbinManager->expects($this->exactly(2))
            ->method('removeRoleForUser')
            ->willReturnCallback(function (string $user, string $role) use (&$removedRoles): bool {
                $removedRoles[] = [$user, $role];

                return true;
            });

        $this->synchronizer->clearUserRoles(1);

        $this->assertSame([
            ['user_1', 'role_1'],
            ['user_1', 'role_2'],
        ], $removedRoles);
    }

    public function test_sync_role_permissions_clears_old_policies_and_adds_new_policies(): void
    {
        $addedPolicies = [];

        $this->casbinManager->method('getPermissionsForRole')
            ->with('role_1')
            ->willReturn([['role_1', 'permission_old', '*']]);

        $this->casbinManager->expects($this->once())
            ->method('removePermissionForRole')
            ->with('role_1', 'permission_old', '*')
            ->willReturn(true);

        $this->casbinManager->expects($this->exactly(2))
            ->method('addPermissionForRole')
            ->willReturnCallback(function (string $role, string $permission, string $action = '*') use (&$addedPolicies): bool {
                $addedPolicies[] = [$role, $permission, $action];

                return true;
            });

        $this->synchronizer->syncRolePermissions(1, [10, 11, 10]);

        $this->assertSame([
            ['role_1', 'permission_10', '*'],
            ['role_1', 'permission_11', '*'],
        ], $addedPolicies);
    }

    public function test_clear_role_permissions_removes_existing_policies(): void
    {
        $removedPolicies = [];

        $this->casbinManager->method('getPermissionsForRole')
            ->with('role_1')
            ->willReturn([
                ['role_1', 'permission_1', '*'],
                ['role_1', 'permission_2'],
            ]);

        $this->casbinManager->expects($this->exactly(2))
            ->method('removePermissionForRole')
            ->willReturnCallback(function (string $role, string $permission, string $action = '*') use (&$removedPolicies): bool {
                $removedPolicies[] = [$role, $permission, $action];

                return true;
            });

        $this->synchronizer->clearRolePermissions(1);

        $this->assertSame([
            ['role_1', 'permission_1', '*'],
            ['role_1', 'permission_2', '*'],
        ], $removedPolicies);
    }
}
