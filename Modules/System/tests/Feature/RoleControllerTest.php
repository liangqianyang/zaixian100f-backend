<?php

declare(strict_types=1);

namespace Modules\System\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\AdminUserModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\RoleModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\PermissionModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\CasbinRuleModel;

class RoleControllerTest extends TestCase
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

        // 创建角色管理权限
        $permissions = [
            ['name' => '角色列表', 'code' => 'system:role:list', 'status' => 1],
            ['name' => '角色详情', 'code' => 'system:role:show', 'status' => 1],
            ['name' => '创建角色', 'code' => 'system:role:create', 'status' => 1],
            ['name' => '更新角色', 'code' => 'system:role:update', 'status' => 1],
            ['name' => '删除角色', 'code' => 'system:role:delete', 'status' => 1],
            ['name' => '所有角色', 'code' => 'system:role:all', 'status' => 1],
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
     * 测试：获取角色列表
     */
    public function test_can_list_roles(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/roles');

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
     * 测试：获取所有角色（下拉选项）
     */
    public function test_can_get_all_roles(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/roles/all');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'code',
                'message',
                'data',
            ]);
    }

    /**
     * 测试：获取角色详情
     */
    public function test_can_show_role(): void
    {
        $role = RoleModel::first();

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/roles/' . $role->id);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'code',
                'message',
                'data' => [
                    'id',
                    'name',
                ],
            ]);
    }

    /**
     * 测试：创建角色
     */
    public function test_can_create_role(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/admin/roles', [
                'name' => '测试角色',
                'description' => '测试角色描述',
                'status' => 1,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'code' => 0,
                'message' => '创建成功',
            ]);

        $this->assertDatabaseHas('roles', [
            'name' => '测试角色',
        ]);
    }

    /**
     * 测试：创建角色 - 验证失败
     */
    public function test_create_role_fails_with_validation_errors(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/admin/roles', []);

        // 验证失败应该返回 422 状态码
        $response->assertStatus(422);
    }

    /**
     * 测试：更新角色
     */
    public function test_can_update_role(): void
    {
        $role = RoleModel::create([
            'name' => '待更新角色',
            'description' => '原描述',
            'status' => 1,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson('/api/admin/roles/' . $role->id, [
                'name' => '已更新角色',
                'description' => '新描述',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'code' => 0,
                'message' => '更新成功',
            ]);

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name' => '已更新角色',
        ]);
    }

    /**
     * 测试：删除角色
     */
    public function test_can_delete_role(): void
    {
        $role = RoleModel::create([
            'name' => '待删除角色',
            'description' => '测试描述',
            'status' => 1,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson('/api/admin/roles/' . $role->id);

        $response->assertStatus(200)
            ->assertJson([
                'code' => 0,
                'message' => '删除成功',
            ]);

        $this->assertDatabaseMissing('roles', [
            'id' => $role->id,
        ]);
    }

    /**
     * 测试：获取不存在的角色
     */
    public function test_show_non_existent_role_returns_404(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/roles/99999');

        $response->assertStatus(404);
    }
}
