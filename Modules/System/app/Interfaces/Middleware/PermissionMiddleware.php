<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\System\Application\Ports\Outbound\TokenServiceInterface;
use Modules\System\Application\Services\AuthorizationService;
use Shared\Domain\Exceptions\ErrorCode\AuthErrorCode;
use Symfony\Component\HttpFoundation\Response;

/**
 * 权限验证中间件
 */
readonly class PermissionMiddleware
{
    public function __construct(
        private AuthorizationService $authorizationService,
        private TokenServiceInterface $tokenService
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        try {
            $userId = $this->tokenService->authenticateCurrentUserId();
            if ($userId === null) {
                return response()->json([
                    'code' => AuthErrorCode::ACCOUNT_NOT_FOUND->getCode(),
                    'message' => AuthErrorCode::ACCOUNT_NOT_FOUND->getMessage(),
                ], 401);
            }

            // 如果指定了权限编码，检查该权限
            if ($permission !== null) {
                if (! $this->authorizationService->hasPermission($userId, $permission)) {
                    return response()->json([
                        'code' => AuthErrorCode::PERMISSION_DENIED->getCode(),
                        'message' => AuthErrorCode::PERMISSION_DENIED->getMessage(),
                    ], 403);
                }
            } else {
                // 否则根据路由路径和方法检查权限
                $routeUri = $request->route()?->uri();
                $path = '/'.ltrim($routeUri ?? $request->path(), '/');
                $method = $request->method();

                if (! $this->authorizationService->hasPathPermission($userId, $path, $method)) {
                    return response()->json([
                        'code' => AuthErrorCode::PERMISSION_DENIED->getCode(),
                        'message' => AuthErrorCode::PERMISSION_DENIED->getMessage(),
                    ], 403);
                }
            }
        } catch (\Throwable $e) {
            return response()->json([
                'code' => AuthErrorCode::TOKEN_INVALID->getCode(),
                'message' => AuthErrorCode::TOKEN_INVALID->getMessage(),
            ], 401);
        }

        return $next($request);
    }
}
