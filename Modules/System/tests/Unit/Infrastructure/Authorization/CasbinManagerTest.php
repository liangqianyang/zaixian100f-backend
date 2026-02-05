<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Infrastructure\Authorization;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\System\Infrastructure\Authorization\CasbinManager;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\CasbinRuleModel;

class CasbinManagerTest extends TestCase
{
    use RefreshDatabase;

    private CasbinManager $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = new CasbinManager();
    }

    /**
     * 测试：获取 Enforcer 实例
     */
    public function test_get_enforcer(): void
    {
        $enforcer = $this->manager->getEnforcer();

        $this->assertNotNull($enforcer);
    }

    /**
     * 测试：添加策略
     */
    public function test_add_policy(): void
    {
        $result = $this->manager->addPolicy('role_test', 'permission_test', '*');

        $this->assertTrue($result);
        $this->assertDatabaseHas('casbin_rules', [
            'ptype' => 'p',
            'v0' => 'role_test',
            'v1' => 'permission_test',
        ]);
    }

    /**
     * 测试：移除策略
     */
    public function test_remove_policy(): void
    {
        $this->manager->addPolicy('role_remove', 'permission_remove', '*');

        $result = $this->manager->removePolicy('role_remove', 'permission_remove', '*');

        $this->assertTrue($result);
    }

    /**
     * 测试：为角色添加权限
     */
    public function test_add_permission_for_role(): void
    {
        $result = $this->manager->addPermissionForRole('role_admin', 'user:list');

        $this->assertTrue($result);
        $this->assertDatabaseHas('casbin_rules', [
            'v0' => 'role_admin',
            'v1' => 'user:list',
        ]);
    }

    /**
     * 测试：移除角色的权限
     */
    public function test_remove_permission_for_role(): void
    {
        $this->manager->addPermissionForRole('role_admin', 'user:delete');

        $result = $this->manager->removePermissionForRole('role_admin', 'user:delete');

        $this->assertTrue($result);
    }

    /**
     * 测试：获取角色的所有权限
     */
    public function test_get_permissions_for_role(): void
    {
        $this->manager->addPermissionForRole('role_viewer', 'view:dashboard');
        $this->manager->addPermissionForRole('role_viewer', 'view:reports');

        $permissions = $this->manager->getPermissionsForRole('role_viewer');

        $this->assertCount(2, $permissions);
    }

    /**
     * 测试：为用户分配角色
     */
    public function test_add_role_for_user(): void
    {
        $result = $this->manager->addRoleForUser('user_1', 'role_admin');

        $this->assertTrue($result);
        $this->assertDatabaseHas('casbin_rules', [
            'ptype' => 'g',
            'v0' => 'user_1',
            'v1' => 'role_admin',
        ]);
    }

    /**
     * 测试：移除用户的角色
     */
    public function test_remove_role_for_user(): void
    {
        $this->manager->addRoleForUser('user_2', 'role_editor');

        $result = $this->manager->removeRoleForUser('user_2', 'role_editor');

        $this->assertTrue($result);
    }

    /**
     * 测试：获取用户的所有角色
     */
    public function test_get_roles_for_user(): void
    {
        $this->manager->addRoleForUser('user_3', 'role_admin');
        $this->manager->addRoleForUser('user_3', 'role_editor');

        $roles = $this->manager->getRolesForUser('user_3');

        $this->assertCount(2, $roles);
        $this->assertContains('role_admin', $roles);
        $this->assertContains('role_editor', $roles);
    }

    /**
     * 测试：权限检查
     */
    public function test_enforce(): void
    {
        $this->manager->addPolicy('role_super', 'admin:access', '*');
        $this->manager->addRoleForUser('user_super', 'role_super');

        $result = $this->manager->enforce('user_super', 'admin:access', '*');

        $this->assertTrue($result);
    }

    /**
     * 测试：权限检查 - 无权限
     */
    public function test_enforce_no_permission(): void
    {
        $result = $this->manager->enforce('user_guest', 'admin:access', '*');

        $this->assertFalse($result);
    }

    /**
     * 测试：重新加载策略
     */
    public function test_reload_policy(): void
    {
        $this->manager->addPolicy('role_reload', 'permission_reload', '*');

        $this->manager->reloadPolicy();

        // 验证策略仍然存在
        $permissions = $this->manager->getPermissionsForRole('role_reload');
        $this->assertNotEmpty($permissions);
    }
}
