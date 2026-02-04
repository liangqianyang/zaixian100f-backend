<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\JWTException;

/**
 * JWT 认证中间件
 */
class JwtAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            if (!$user) {
                return response()->json([
                    'code' => 401,
                    'message' => '用户不存在',
                ], 401);
            }
        } catch (TokenExpiredException $e) {
            return response()->json([
                'code' => 401,
                'message' => 'Token已过期',
            ], 401);
        } catch (JWTException $e) {
            return response()->json([
                'code' => 401,
                'message' => '无效的Token',
            ], 401);
        }

        return $next($request);
    }
}
