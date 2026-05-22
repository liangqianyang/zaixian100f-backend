<?php

declare(strict_types=1);

namespace Modules\System\Application\DTOs;

use JsonSerializable;

readonly class LoginResult implements JsonSerializable
{
    public function __construct(
        public string $token,
        public AdminUserProfile $user
    ) {}

    /**
     * @return array{token: string, user: array<string, mixed>}
     */
    public function toArray(): array
    {
        return [
            'token' => $this->token,
            'user' => $this->user->toArray(),
        ];
    }

    /**
     * @return array{token: string, user: array<string, mixed>}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
