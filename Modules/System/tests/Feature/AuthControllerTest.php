<?php

declare(strict_types=1);

namespace Modules\System\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\AdminUserModel;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 测试：登录成功
     */
    public function test_login_successfully(): void
    {
        // 创建测试用户
        $user = AdminUserModel::create([
            'username' => 'testuser',
            'password' => bcrypt('password123'),
            'realname' => '测试用户',
            'status' => 1,
        ]);

        $response = $this->postJson('/api/admin/login', [
            'username' => 'testuser',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'code',
                'message',
                'data' => [
                    'token',
                    'user',
                ],
            ])
            ->assertJson([
                'code' => 0,
                'message' => '登录成功',
            ]);

        $this->assertDatabaseHas('behavior_logs', [
            'action_name' => 'backend_login',
            'action_label' => '登录后台',
            'user_id' => $user->id,
            'user_name' => '测试用户',
            'path' => '/api/admin/login',
            'method' => 'POST',
            'status_code' => 200,
        ]);
    }

    /**
     * 测试：登录失败 - 用户名或密码错误
     */
    public function test_login_fails_with_wrong_credentials(): void
    {
        AdminUserModel::create([
            'username' => 'testuser',
            'password' => bcrypt('password123'),
            'realname' => '测试用户',
            'status' => 1,
        ]);

        $response = $this->postJson('/api/admin/login', [
            'username' => 'testuser',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'message' => '用户名或密码错误',
            ]);
    }

    /**
     * 测试：登录失败 - 用户不存在
     */
    public function test_login_fails_when_user_not_found(): void
    {
        $response = $this->postJson('/api/admin/login', [
            'username' => 'nonexistent',
            'password' => 'password123',
        ]);

        $response->assertStatus(401);
    }

    /**
     * 测试：登录失败 - 缺少必填字段
     */
    public function test_login_fails_with_validation_errors(): void
    {
        $response = $this->postJson('/api/admin/login', []);

        // 验证失败应该返回非 200 状态码
        $response->assertStatus(422);
    }

    /**
     * 测试：登录失败 - 用户被禁用
     */
    public function test_login_fails_when_user_disabled(): void
    {
        AdminUserModel::create([
            'username' => 'disableduser',
            'password' => bcrypt('password123'),
            'realname' => '禁用用户',
            'status' => 0,
        ]);

        $response = $this->postJson('/api/admin/login', [
            'username' => 'disableduser',
            'password' => 'password123',
        ]);

        $response->assertStatus(401);
    }

    /**
     * 测试：获取当前用户信息 - 未登录
     */
    public function test_me_fails_without_token(): void
    {
        $response = $this->getJson('/api/admin/me');

        $response->assertStatus(401);
    }

    /**
     * 测试：获取当前用户信息 - 已登录
     */
    public function test_me_returns_user_info_when_authenticated(): void
    {
        $user = AdminUserModel::create([
            'username' => 'testuser',
            'password' => bcrypt('password123'),
            'realname' => '测试用户',
            'status' => 1,
        ]);

        // 先登录获取 token
        $loginResponse = $this->postJson('/api/admin/login', [
            'username' => 'testuser',
            'password' => 'password123',
        ]);

        $token = $loginResponse->json('data.token');

        // 使用 token 访问 me 接口
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/admin/me');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'code',
                'message',
                'data' => [
                    'user',
                ],
            ]);
    }

    /**
     * 测试：退出登录
     */
    public function test_logout_successfully(): void
    {
        $user = AdminUserModel::create([
            'username' => 'testuser',
            'password' => bcrypt('password123'),
            'realname' => '测试用户',
            'status' => 1,
        ]);

        // 先登录获取 token
        $loginResponse = $this->postJson('/api/admin/login', [
            'username' => 'testuser',
            'password' => 'password123',
        ]);

        $token = $loginResponse->json('data.token');

        // 退出登录
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/admin/logout');

        $response->assertStatus(200)
            ->assertJson([
                'code' => 0,
                'message' => '退出成功',
            ]);
    }
}
