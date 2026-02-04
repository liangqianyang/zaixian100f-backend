<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Modules\System\Domain\Services\AuthorizationService;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * 权限验证中间件
 */
class PermissionMiddleware
{
    public function __construct(
        private AuthorizationService $authorizationService
    ) {
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            if (!$user) {
                return response()->json([
                    'code' => 401,
                    'message' => '用户不存在',
                ], 401);
            }

            $userId = $user->id;

            // 如果指定了权限编码，检查该权限
            if ($permission !== null) {
                if (!$this->authorizationService->hasPermission($userId, $permission)) {
                    return response()->json([
                        'code' => 403,
                        'message' => '没有操作权限',
                    ], 403);
                }
            } else {
                // 否则根据路由路径和方法检查权限
                $path = '/' . ltrim($request->path(), '/');
                $method = $request->method();

                if (!$this->authorizationService->hasPathPermission($userId, $path, $method)) {
                    return response()->json([
                        'code' => 403,
                        'message' => '没有操作权限',
                    ], 403);
                }
            }
        } catch (\Exception $e) {
            return response()->json([
                'code' => 401,
                'message' => '认证失败',
            ], 401);
        }

        return $next($request);
    }
}
