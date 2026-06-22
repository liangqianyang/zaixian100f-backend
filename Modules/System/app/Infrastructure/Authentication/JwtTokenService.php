<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Authentication;

use Modules\System\Application\Ports\Outbound\TokenServiceInterface;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\AdminUserModel;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * JWT Token 服务实现
 */
class JwtTokenService implements TokenServiceInterface
{
    /** 为指定用户签发 JWT；用户不存在返回 null。 */
    public function issueForUserId(int $userId): ?string
    {
        $model = AdminUserModel::find($userId);
        if ($model === null) {
            return null;
        }

        return JWTAuth::fromUser($model);
    }

    /** 基于当前请求中的 Token 刷新新 Token；失败返回 null。 */
    public function refresh(): ?string
    {
        try {
            return JWTAuth::refresh();
        } catch (\Throwable) {
            return null;
        }
    }

    /** 使当前请求中的 Token 失效（登出）。 */
    public function invalidateCurrent(): void
    {
        $token = JWTAuth::getToken();
        if ($token !== null && $token !== false) {
            JWTAuth::invalidate($token);
        }
    }

    /** 解析当前 Token 并返回对应用户 id；无对应用户返回 null，Token 无效时抛底层异常。 */
    public function authenticateCurrentUserId(): ?int
    {
        $model = JWTAuth::parseToken()->authenticate();

        return $model === null || $model === false ? null : (int) $model->id;
    }
}
