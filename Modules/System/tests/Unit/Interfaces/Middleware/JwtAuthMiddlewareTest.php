<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Interfaces\Middleware;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\AdminUserModel;
use Modules\System\Interfaces\Middleware\JwtAuthMiddleware;
use Shared\Domain\Exceptions\ErrorCode\AuthErrorCode;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class JwtAuthMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private JwtAuthMiddleware $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->middleware = new JwtAuthMiddleware;
    }

    /**
     * 创建带有 Token 的请求并绑定到应用
     */
    private function createRequestWithToken(string $uri, string $method, string $token): Request
    {
        $request = Request::create($uri, $method);
        $request->headers->set('Authorization', 'Bearer '.$token);
        $this->app->instance('request', $request);

        return $request;
    }

    /**
     * 测试：有效 Token 认证通过
     */
    public function test_valid_token_passes(): void
    {
        $user = AdminUserModel::create([
            'username' => 'testuser',
            'password' => bcrypt('password'),
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '13800138000',
            'status' => 1,
        ]);

        $token = JWTAuth::fromUser($user);
        $request = $this->createRequestWithToken('/api/admin/users', 'GET', $token);

        $response = $this->middleware->handle($request, function ($req) {
            return response()->json(['success' => true]);
        });

        $this->assertEquals(200, $response->getStatusCode());
    }

    /**
     * 测试：无 Token 返回 401
     */
    public function test_missing_token_returns_401(): void
    {
        $request = Request::create('/api/admin/users', 'GET');

        $response = $this->middleware->handle($request, function ($req) {
            return response()->json(['success' => true]);
        });

        $this->assertEquals(401, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals(AuthErrorCode::TOKEN_INVALID->getCode(), $content['code']);
        $this->assertEquals(AuthErrorCode::TOKEN_INVALID->getMessage(), $content['message']);
    }

    /**
     * 测试：无效 Token 返回 401
     */
    public function test_invalid_token_returns_401(): void
    {
        $request = Request::create('/api/admin/users', 'GET');
        $request->headers->set('Authorization', 'Bearer invalid_token');

        $response = $this->middleware->handle($request, function ($req) {
            return response()->json(['success' => true]);
        });

        $this->assertEquals(401, $response->getStatusCode());
    }

    /**
     * 测试：用户不存在返回 401
     */
    public function test_deleted_user_returns_401(): void
    {
        $user = AdminUserModel::create([
            'username' => 'deleteduser',
            'password' => bcrypt('password'),
            'name' => 'Deleted User',
            'email' => 'deleted@example.com',
            'phone' => '13800138002',
            'status' => 1,
        ]);

        $token = JWTAuth::fromUser($user);
        $user->delete();

        $request = $this->createRequestWithToken('/api/admin/users', 'GET', $token);

        $response = $this->middleware->handle($request, function ($req) {
            return response()->json(['success' => true]);
        });

        $this->assertEquals(401, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals(AuthErrorCode::ACCOUNT_NOT_FOUND->getCode(), $content['code']);
        $this->assertEquals(AuthErrorCode::ACCOUNT_NOT_FOUND->getMessage(), $content['message']);
    }
}
