<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;

/**
 * Token 自动刷新中间件
 * 在 Token 最后 1 小时内有操作时自动刷新
 */
class TokenRefreshMiddleware
{
    /**
     * Token 刷新阈值（秒）- 最后 1 小时
     */
    private const REFRESH_THRESHOLD = 3600;

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $payload = JWTAuth::parseToken()->getPayload();
            $exp = $payload->get('exp');
            $now = time();

            // 如果 Token 在最后 1 小时内，自动刷新
            if ($exp - $now <= self::REFRESH_THRESHOLD && $exp > $now) {
                $newToken = JWTAuth::refresh();
                $response->headers->set('Authorization', 'Bearer ' . $newToken);
                $response->headers->set('Access-Control-Expose-Headers', 'Authorization');
            }
        } catch (TokenExpiredException $e) {
            // Token 已过期，尝试刷新
            try {
                $newToken = JWTAuth::refresh();
                $response->headers->set('Authorization', 'Bearer ' . $newToken);
                $response->headers->set('Access-Control-Expose-Headers', 'Authorization');
            } catch (\Exception $e) {
                // 刷新失败，不处理
            }
        } catch (\Exception $e) {
            // 其他异常，不处理
        }

        return $response;
    }
}
