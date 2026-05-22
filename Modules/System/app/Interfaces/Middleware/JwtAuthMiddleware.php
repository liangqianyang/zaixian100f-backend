<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Middleware;

use Closure;
use Illuminate\Http\Request;
use Shared\Domain\Exceptions\ErrorCode\AuthErrorCode;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * JWT 认证中间件
 */
class JwtAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            if (! $user) {
                return response()->json([
                    'code' => AuthErrorCode::ACCOUNT_NOT_FOUND->getCode(),
                    'message' => AuthErrorCode::ACCOUNT_NOT_FOUND->getMessage(),
                ], 401);
            }
        } catch (TokenExpiredException $e) {
            return response()->json([
                'code' => AuthErrorCode::TOKEN_EXPIRED->getCode(),
                'message' => AuthErrorCode::TOKEN_EXPIRED->getMessage(),
            ], 401);
        } catch (JWTException $e) {
            return response()->json([
                'code' => AuthErrorCode::TOKEN_INVALID->getCode(),
                'message' => AuthErrorCode::TOKEN_INVALID->getMessage(),
            ], 401);
        }

        return $next($request);
    }
}
