<?php

declare(strict_types=1);

namespace Modules\System\Application\Ports\Outbound;

/**
 * 认证 Token 服务
 */
interface TokenServiceInterface
{
    /**
     * 为用户签发 Token
     */
    public function issueForUserId(int $userId): ?string;

    /**
     * 刷新当前 Token
     */
    public function refresh(): ?string;

    /**
     * 使当前 Token 失效
     */
    public function invalidateCurrent(): void;

    /**
     * 获取当前 Token 对应的用户 ID，无对应用户时返回 null，Token 无效时抛出底层认证异常
     */
    public function authenticateCurrentUserId(): ?int;
}
