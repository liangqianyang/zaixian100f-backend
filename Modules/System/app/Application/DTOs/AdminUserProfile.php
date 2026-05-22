<?php

declare(strict_types=1);

namespace Modules\System\Application\DTOs;

use JsonSerializable;
use Modules\System\Domain\Entities\AdminUser;

readonly class AdminUserProfile implements JsonSerializable
{
    public function __construct(
        public int $id,
        public string $username,
        public string $realname,
        public string $email,
        public string $phone,
        public string $avatar
    ) {}

    public static function fromEntity(AdminUser $user): ?self
    {
        $userId = $user->getId()?->getValue();
        if ($userId === null) {
            return null;
        }

        return new self(
            id: $userId,
            username: $user->getUsername(),
            realname: $user->getRealname(),
            email: $user->getEmail()->getValue(),
            phone: $user->getPhone()->getValue(),
            avatar: $user->getAvatar()
        );
    }

    public function displayName(): string
    {
        return $this->realname !== '' ? $this->realname : $this->username;
    }

    /**
     * @return array{id: int, username: string, realname: string, email: string, phone: string, avatar: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'realname' => $this->realname,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar' => $this->avatar,
        ];
    }

    /**
     * @return array{id: int, username: string, realname: string, email: string, phone: string, avatar: string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
