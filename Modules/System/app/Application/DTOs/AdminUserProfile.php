<?php

declare(strict_types=1);

namespace Modules\System\Application\DTOs;

use JsonSerializable;
use Modules\System\Domain\Entities\AdminUser;

/** 当前用户档案 DTO（登录返回与当前用户信息共用）。 */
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

    /** 由用户实体构造档案；实体尚未持久化（无 id）时返回 null。 */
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

    /** 展示名：优先真实姓名，为空时回退到用户名。 */
    public function displayName(): string
    {
        return $this->realname !== '' ? $this->realname : $this->username;
    }

    /** 转为关联数组（供接口输出与序列化）。 */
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

    /** JsonSerializable 实现：直接复用 toArray。 */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
