<?php

declare(strict_types=1);

namespace Modules\System\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\AdminUserModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\RoleModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\PermissionModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\CasbinRuleModel;

class AdminUserControllerTest extends TestCase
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
        // 创建管理员用户
        $this->adminUser = AdminUserModel::create([
            'username' => 'admin',
            'password' => bcrypt('password123'),
            'realname' => '管理员',
            'status' => 1,
        ]);

        // 创建角色
        $role = RoleModel::create([
            'name' => '超级管理员',
            'description' => '拥有所有权限',
            'status' => 1,
        ]);

        // 创建权限
        $permissions = [
            ['name' => '用户列表', 'code' => 'system:admin_user:list', 'status' => 1],
            ['name' => '用户详情', 'code' => 'system:admin_user:show', 'status' => 1],
            ['name' => '创建用户', 'code' => 'system:admin_user:create', 'status' => 1],
            ['name' => '更新用户', 'code' => 'system:admin_user:update', 'status' => 1],
            ['name' => '删除用户', 'code' => 'system:admin_user:delete', 'status' => 1],
        ];

        foreach ($permissions as $permData) {
            $permission = PermissionModel::create($permData);
            $role->permissions()->attach($permission->id);

            // 添加 Casbin 规则
            CasbinRuleModel::create([
                'ptype' => 'p',
                'v0' => 'role_' . $role->id,
                'v1' => 'permission_' . $permission->id,
            ]);
        }

        // 为用户分配角色
        $this->adminUser->roles()->attach($role->id);

        // 添加用户角色的 Casbin 规则
        CasbinRuleModel::create([
            'ptype' => 'g',
            'v0' => 'user_' . $this->adminUser->id,
            'v1' => 'role_' . $role->id,
        ]);

        // 登录获取 token
        $response = $this->postJson('/api/admin/login', [
            'username' => 'admin',
            'password' => 'password123',
        ]);

        $this->token = $response->json('data.token');
    }

    /**
     * 测试：获取用户列表
     */
    public function test_can_list_users(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/admin-users');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'code',
                'message',
                'data' => [
                    'list',
                    'total',
                    'page',
                    'per_page',
                ],
            ]);
    }

    /**
     * 测试：获取用户列表 - 未认证
     */
    public function test_list_users_requires_authentication(): void
    {
        $response = $this->getJson('/api/admin/admin-users');

        $response->assertStatus(401);
    }

    /**
     * 测试：获取用户详情
     */
    public function test_can_show_user(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/admin-users/' . $this->adminUser->id);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'code',
                'message',
                'data' => [
                    'id',
                    'username',
                    'realname',
                ],
            ]);
    }

    /**
     * 测试：获取不存在的用户
     */
    public function test_show_non_existent_user_returns_404(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/admin/admin-users/99999');

        $response->assertStatus(404);
    }

    /**
     * 测试：创建用户
     */
    public function test_can_create_user(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/admin/admin-users', [
                'username' => 'newuser',
                'password' => 'password123',
                'realname' => '新用户',
                'email' => 'newuser@example.com',
                'phone' => '13800138001',
                'status' => 1,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'code' => 0,
                'message' => '创建成功',
            ]);

        $this->assertDatabaseHas('admin_users', [
            'username' => 'newuser',
            'realname' => '新用户',
        ]);
    }

    /**
     * 测试：创建用户 - 用户名已存在
     */
    public function test_create_user_fails_when_username_exists(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/admin/admin-users', [
                'username' => 'admin',
                'password' => 'password123',
                'realname' => '重复用户',
            ]);

        $response->assertStatus(400);
    }

    /**
     * 测试：创建用户 - 验证失败
     */
    public function test_create_user_fails_with_validation_errors(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/admin/admin-users', []);

        // 验证失败应该返回 422 状态码
        $response->assertStatus(422);
    }

    /**
     * 测试：更新用户
     */
    public function test_can_update_user(): void
    {
        $user = AdminUserModel::create([
            'username' => 'updateuser',
            'password' => bcrypt('password123'),
            'realname' => '待更新用户',
            'status' => 1,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson('/api/admin/admin-users/' . $user->id, [
                'realname' => '已更新用户',
                'email' => 'updated@example.com',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'code' => 0,
                'message' => '更新成功',
            ]);

        $this->assertDatabaseHas('admin_users', [
            'id' => $user->id,
            'realname' => '已更新用户',
        ]);
    }

    /**
     * 测试：删除用户
     */
    public function test_can_delete_user(): void
    {
        $user = AdminUserModel::create([
            'username' => 'deleteuser',
            'password' => bcrypt('password123'),
            'realname' => '待删除用户',
            'status' => 1,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson('/api/admin/admin-users/' . $user->id);

        $response->assertStatus(200)
            ->assertJson([
                'code' => 0,
                'message' => '删除成功',
            ]);

        $this->assertDatabaseMissing('admin_users', [
            'id' => $user->id,
        ]);
    }
}
