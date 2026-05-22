<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Interfaces\Middleware;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Modules\System\Application\Ports\Outbound\TokenServiceInterface;
use Modules\System\Application\Services\AuthorizationService;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\AdminUserModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\CasbinRuleModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\PermissionModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\RoleModel;
use Modules\System\Interfaces\Middleware\PermissionMiddleware;
use Shared\Domain\Exceptions\ErrorCode\AuthErrorCode;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class PermissionMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private PermissionMiddleware $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        $authService = $this->app->make(AuthorizationService::class);
        $tokenService = $this->app->make(TokenServiceInterface::class);
        $this->middleware = new PermissionMiddleware($authService, $tokenService);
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
     * 测试：有权限通过
     */
    public function test_user_with_permission_passes(): void
    {
        $user = AdminUserModel::create([
            'username' => 'permuser',
            'password' => bcrypt('password'),
            'name' => 'Perm User',
            'email' => 'perm@example.com',
            'phone' => '13800138000',
            'status' => 1,
        ]);

        $role = RoleModel::create([
            'name' => 'admin',
            'code' => 'admin',
            'description' => 'Admin role',
            'status' => 1,
        ]);

        $permission = PermissionModel::create([
            'name' => '用户列表',
            'code' => 'user:list',
            'type' => 1,
            'path' => '/api/admin/users',
            'method' => 'GET',
            'status' => 1,
        ]);

        $user->roles()->attach($role->id);
        $role->permissions()->attach($permission->id);

        CasbinRuleModel::create([
            'ptype' => 'p',
            'v0' => 'role_'.$role->id,
            'v1' => 'permission_'.$permission->id,
            'v2' => '*',
        ]);
        CasbinRuleModel::create([
            'ptype' => 'g',
            'v0' => 'user_'.$user->id,
            'v1' => 'role_'.$role->id,
        ]);

        $token = JWTAuth::fromUser($user);
        $request = $this->createRequestWithToken('/api/admin/users', 'GET', $token);

        $response = $this->middleware->handle($request, function ($req) {
            return response()->json(['success' => true]);
        }, 'user:list');

        $this->assertEquals(200, $response->getStatusCode());
    }

    /**
     * 测试：无权限返回 403
     */
    public function test_user_without_permission_returns_403(): void
    {
        $user = AdminUserModel::create([
            'username' => 'nopermuser',
            'password' => bcrypt('password'),
            'name' => 'No Perm User',
            'email' => 'noperm@example.com',
            'phone' => '13800138001',
            'status' => 1,
        ]);

        $token = JWTAuth::fromUser($user);
        $request = $this->createRequestWithToken('/api/admin/users', 'GET', $token);

        $response = $this->middleware->handle($request, function ($req) {
            return response()->json(['success' => true]);
        }, 'user:list');

        $this->assertEquals(403, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertEquals(AuthErrorCode::PERMISSION_DENIED->getCode(), $content['code']);
        $this->assertEquals(AuthErrorCode::PERMISSION_DENIED->getMessage(), $content['message']);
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
     * 测试：用户被删除返回 401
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

    /**
     * 测试：路径权限检查 - 未配置的路径默认拒绝
     */
    public function test_path_permission_rejects_unconfigured_path(): void
    {
        $user = AdminUserModel::create([
            'username' => 'pathuser',
            'password' => bcrypt('password'),
            'name' => 'Path User',
            'email' => 'path@example.com',
            'phone' => '13800138003',
            'status' => 1,
        ]);

        // 不创建任何权限配置，未配置的路径默认拒绝
        $token = JWTAuth::fromUser($user);
        $request = $this->createRequestWithToken('/api/admin/unconfigured', 'GET', $token);

        $response = $this->middleware->handle($request, function ($req) {
            return response()->json(['success' => true]);
        });

        $this->assertEquals(403, $response->getStatusCode());
    }
}
