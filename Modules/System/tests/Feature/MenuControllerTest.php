<?php

declare(strict_types=1);

namespace Modules\System\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\AdminUserModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\RoleModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\PermissionModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\MenuModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\CasbinRuleModel;

class MenuControllerTest extends TestCase
{
    use RefreshDatabase;

    private string $token;
    private AdminUserModel $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setupAuthenticatedUser();
    }

    /**
     * 设置已认证用户
     */
    private function setupAuthenticatedUser(): void
    {
        $this->adminUser = AdminUserModel::create([
            'username' => 'admin',
            'password' => bcrypt('password123'),
            'realname' => '管理员',
            'status' => 1,
        ]);

        $role = RoleModel::create([
            'name' => '超级管理员',
            'description' => '拥有所有权限',
            'status' => 1,
        ]);

        $permissions = [
            ['name' => '菜单列表', 'code' => 'system:menu:list', 'status' => 1],
            ['name' => '菜单树', 'code' => 'system:menu:tree', 'status' => 1],
            ['name' => '菜单详情', 'code' => 'system:menu:show', 'status' => 1],
            ['name' => '创建菜单', 'code' => 'system:menu:create', 'status' => 1],
            ['name' => '更新菜单', 'code' => 'system:menu:update', 'status' => 1],
            ['name' => '删除菜单', 'code' => 'system:menu:delete', 'status' => 1],
        ];

        foreach ($permissions as $permData) {
            $permission = PermissionModel::create($permData);
            $role->permissions()->attach($permission->id);

            CasbinRuleModel::create([
                'ptype' => 'p',
                'v0' => 'role_' . $role->id,
                'v1' => 'permission_' . $permission->id,
            ]);
        }

        $this->adminUser->roles()->attach($role->id);

        CasbinRuleModel::create([
            'ptype' => 'g',
            'v0' => 'user_' . $this->adminUser->id,
            'v1' => 'role_' . $role->id,
        ]);

        $response = $this->postJson('/api/admin/login', [
            'username' => 'admin',
            'password' => 'password123',
        ]);

        $this->token = $response->json('data.token');
    }

    /**
     * 测试：获取菜单列表
     */
    public function test_can_list_menus(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/menus');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'code',
                'message',
                'data' => [
                    'list',
                    'total',
                ],
            ]);
    }

    /**
     * 测试：获取菜单树
     */
    public function test_can_get_menu_tree(): void
    {
        // 创建测试菜单
        MenuModel::create([
            'name' => '系统管理',
            'code' => 'system',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/menus/tree');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'code',
                'message',
                'data',
            ]);
    }

    /**
     * 测试：获取菜单详情
     */
    public function test_can_show_menu(): void
    {
        $menu = MenuModel::create([
            'name' => '用户管理',
            'code' => 'user_management',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/menus/' . $menu->id);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'code',
                'message',
                'data' => [
                    'id',
                    'name',
                    'code',
                ],
            ]);
    }

    /**
     * 测试：获取不存在的菜单
     */
    public function test_show_non_existent_menu_returns_404(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/menus/99999');

        $response->assertStatus(404);
    }

    /**
     * 测试：创建菜单
     */
    public function test_can_create_menu(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/admin/menus', [
                'name' => '新菜单',
                'code' => 'new_menu',
                'type' => 1,
                'sort' => 10,
                'status' => 1,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'code' => 0,
                'message' => '创建成功',
            ]);

        $this->assertDatabaseHas('menus', [
            'name' => '新菜单',
            'code' => 'new_menu',
        ]);
    }

    /**
     * 测试：创建菜单 - 验证失败
     */
    public function test_create_menu_fails_with_validation_errors(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/admin/menus', []);

        $response->assertStatus(422);
    }

    /**
     * 测试：更新菜单
     */
    public function test_can_update_menu(): void
    {
        $menu = MenuModel::create([
            'name' => '原菜单',
            'code' => 'original_menu',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson('/api/admin/menus/' . $menu->id, [
                'name' => '更新后菜单',
                'code' => 'updated_menu',
                'type' => 1,
                'sort' => 5,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'code' => 0,
                'message' => '更新成功',
            ]);

        $this->assertDatabaseHas('menus', [
            'id' => $menu->id,
            'name' => '更新后菜单',
        ]);
    }

    /**
     * 测试：删除菜单
     */
    public function test_can_delete_menu(): void
    {
        $menu = MenuModel::create([
            'name' => '待删除菜单',
            'code' => 'delete_menu',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson('/api/admin/menus/' . $menu->id);

        $response->assertStatus(200)
            ->assertJson([
                'code' => 0,
                'message' => '删除成功',
            ]);

        $this->assertDatabaseMissing('menus', [
            'id' => $menu->id,
        ]);
    }

    /**
     * 测试：菜单列表 - 未认证
     */
    public function test_list_menus_requires_authentication(): void
    {
        $response = $this->getJson('/api/admin/menus');

        $response->assertStatus(401);
    }
}
