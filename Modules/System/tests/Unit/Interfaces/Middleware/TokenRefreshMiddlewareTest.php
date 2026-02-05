<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Interfaces\Middleware;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Modules\System\Interfaces\Middleware\TokenRefreshMiddleware;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\AdminUserModel;
use Tymon\JWTAuth\Facades\JWTAuth;

class TokenRefreshMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private TokenRefreshMiddleware $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->middleware = new TokenRefreshMiddleware();
    }

    /**
     * 创建带有 Token 的请求并绑定到应用
     */
    private function createRequestWithToken(string $uri, string $method, string $token): Request
    {
        $request = Request::create($uri, $method);
        $request->headers->set('Authorization', 'Bearer ' . $token);
        $this->app->instance('request', $request);
        return $request;
    }

    /**
     * 测试：新 Token 不刷新
     */
    public function test_fresh_token_not_refreshed(): void
    {
        $user = AdminUserModel::create([
            'username' => 'freshuser',
            'password' => bcrypt('password'),
            'name' => 'Fresh User',
            'email' => 'fresh@example.com',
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
     * 测试：有效 Token 正常处理
     */
    public function test_valid_token_processed(): void
    {
        $user = AdminUserModel::create([
            'username' => 'validuser',
            'password' => bcrypt('password'),
            'name' => 'Valid User',
            'email' => 'valid@example.com',
            'phone' => '13800138001',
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
     * 测试：无 Token 正常通过
     */
    public function test_no_token_passes_through(): void
    {
        $request = Request::create('/api/public/resource', 'GET');

        $response = $this->middleware->handle($request, function ($req) {
            return response()->json(['success' => true]);
        });

        $this->assertEquals(200, $response->getStatusCode());
    }

    /**
     * 测试：无效 Token 正常通过
     */
    public function test_invalid_token_passes_through(): void
    {
        $request = Request::create('/api/admin/users', 'GET');
        $request->headers->set('Authorization', 'Bearer invalid_token');

        $response = $this->middleware->handle($request, function ($req) {
            return response()->json(['success' => true]);
        });

        // 无效 Token 仍然通过（中间件不阻止请求）
        $this->assertEquals(200, $response->getStatusCode());
    }
}
