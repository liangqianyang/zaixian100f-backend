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

class PermissionControllerTest extends TestCase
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
            ['name' => '权限列表', 'code' => 'system:permission:list', 'status' => 1],
            ['name' => '所有权限', 'code' => 'system:permission:all', 'status' => 1],
            ['name' => '权限详情', 'code' => 'system:permission:show', 'status' => 1],
            ['name' => '创建权限', 'code' => 'system:permission:create', 'status' => 1],
            ['name' => '更新权限', 'code' => 'system:permission:update', 'status' => 1],
            ['name' => '删除权限', 'code' => 'system:permission:delete', 'status' => 1],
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
     * 测试：获取权限列表
     */
    public function test_can_list_permissions(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/permissions');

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
     * 测试：获取所有启用权限
     */
    public function test_can_get_all_permissions(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/permissions/all');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'code',
                'message',
                'data',
            ]);
    }

    /**
     * 测试：获取权限详情
     */
    public function test_can_show_permission(): void
    {
        $permission = PermissionModel::first();

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/permissions/' . $permission->id);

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
     * 测试：获取不存在的权限
     */
    public function test_show_non_existent_permission_returns_404(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/permissions/99999');

        $response->assertStatus(404);
    }

    /**
     * 测试：创建权限
     */
    public function test_can_create_permission(): void
    {
        $menu = MenuModel::create([
            'name' => '测试菜单',
            'code' => 'test_menu',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/admin/permissions', [
                'name' => '新权限',
                'code' => 'test:new:permission',
                'menu_id' => $menu->id,
                'type' => 2,
                'status' => 1,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'code' => 0,
                'message' => '创建成功',
            ]);

        $this->assertDatabaseHas('permissions', [
            'name' => '新权限',
            'code' => 'test:new:permission',
        ]);
    }

    /**
     * 测试：创建权限 - 验证失败
     */
    public function test_create_permission_fails_with_validation_errors(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/admin/permissions', []);

        $response->assertStatus(422);
    }

    /**
     * 测试：更新权限
     */
    public function test_can_update_permission(): void
    {
        $permission = PermissionModel::create([
            'name' => '原权限',
            'code' => 'original:permission',
            'status' => 1,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson('/api/admin/permissions/' . $permission->id, [
                'name' => '更新后权限',
                'code' => 'updated:permission',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'code' => 0,
                'message' => '更新成功',
            ]);

        $this->assertDatabaseHas('permissions', [
            'id' => $permission->id,
            'name' => '更新后权限',
        ]);
    }

    /**
     * 测试：删除权限
     */
    public function test_can_delete_permission(): void
    {
        $permission = PermissionModel::create([
            'name' => '待删除权限',
            'code' => 'delete:permission',
            'status' => 1,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson('/api/admin/permissions/' . $permission->id);

        $response->assertStatus(200)
            ->assertJson([
                'code' => 0,
                'message' => '删除成功',
            ]);

        $this->assertDatabaseMissing('permissions', [
            'id' => $permission->id,
        ]);
    }

    /**
     * 测试：权限列表 - 未认证
     */
    public function test_list_permissions_requires_authentication(): void
    {
        $response = $this->getJson('/api/admin/permissions');

        $response->assertStatus(401);
    }

    /**
     * 测试：创建权限 - 重复的 code
     */
    public function test_create_permission_fails_with_duplicate_code(): void
    {
        PermissionModel::create([
            'name' => '已存在权限',
            'code' => 'existing:permission',
            'status' => 1,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/admin/permissions', [
                'name' => '新权限',
                'code' => 'existing:permission',
                'type' => 1,
                'status' => 1,
            ]);

        $response->assertStatus(400);
    }

    /**
     * 测试：更新权限 - 不存在的权限
     */
    public function test_update_non_existent_permission(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson('/api/admin/permissions/99999', [
                'name' => '更新权限',
                'code' => 'updated:permission',
            ]);

        $response->assertStatus(400);
    }

    /**
     * 测试：删除权限 - 不存在的权限
     */
    public function test_delete_non_existent_permission(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson('/api/admin/permissions/99999');

        $response->assertStatus(400);
    }

    /**
     * 测试：权限列表 - 带筛选条件
     */
    public function test_list_permissions_with_filters(): void
    {
        PermissionModel::create([
            'name' => '筛选测试权限',
            'code' => 'filter:test',
            'status' => 1,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/permissions?name=筛选测试');

        $response->assertStatus(200);
    }

    /**
     * 测试：权限列表 - 带分页
     */
    public function test_list_permissions_with_pagination(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/permissions?page=1&per_page=5');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'list',
                    'total',
                    'page',
                    'per_page',
                ],
            ]);

        $content = $response->json();
        $this->assertEquals(1, $content['data']['page']);
        $this->assertEquals(5, $content['data']['per_page']);
    }

    /**
     * 测试：权限列表 - 带菜单名称缓存
     */
    public function test_list_permissions_with_menu_name_cache(): void
    {
        $menu = MenuModel::create([
            'name' => '缓存测试菜单',
            'code' => 'cache_test_menu',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        PermissionModel::create([
            'name' => '缓存测试权限',
            'code' => 'cache:test:permission',
            'menu_id' => $menu->id,
            'status' => 1,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/permissions');

        $response->assertStatus(200);
    }
}
