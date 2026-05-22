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
    public function issueForUserId(int $userId): ?string
    {
        $model = AdminUserModel::find($userId);
        if ($model === null) {
            return null;
        }

        return JWTAuth::fromUser($model);
    }

    public function refresh(): ?string
    {
        try {
            return JWTAuth::refresh();
        } catch (\Throwable) {
            return null;
        }
    }

    public function invalidateCurrent(): void
    {
        $token = JWTAuth::getToken();
        if ($token !== null && $token !== false) {
            JWTAuth::invalidate($token);
        }
    }

    public function authenticateCurrentUserId(): ?int
    {
        $model = JWTAuth::parseToken()->authenticate();

        return $model === null || $model === false ? null : (int) $model->id;
    }
}
