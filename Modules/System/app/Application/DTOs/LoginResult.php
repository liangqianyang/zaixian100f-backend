<?php

declare(strict_types=1);

namespace Modules\System\Application\DTOs;

use JsonSerializable;

/** 登录结果 DTO：JWT Token + 用户档案。 */
readonly class LoginResult implements JsonSerializable
{
    public function __construct(
        public string $token,
        public AdminUserProfile $user
    ) {}

    /** 转为关联数组（token + 用户信息）。 */
    public function toArray(): array
    {
        return [
            'token' => $this->token,
            'user' => $this->user->toArray(),
        ];
    }

    /** JsonSerializable 实现：直接复用 toArray。 */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
