<?php

declare(strict_types=1);

namespace Modules\System\Application\Commands;

use Modules\System\Application\Commands\Concerns\ParsesNullableFields;

/**
 * 更新后台用户命令。
 * 每个字段配 has* 标志位，区分"未传"与"显式传 null"，支持部分更新。
 */
readonly class UpdateAdminUserCommand
{
    use ParsesNullableFields;

    /**
     * @param  array<int>|null  $roleIds  角色 id 列表，null 表示不更新
     */
    public function __construct(
        public ?string $username = null,
        public bool $hasUsername = false,
        public ?string $realname = null,
        public bool $hasRealname = false,
        public ?string $email = null,
        public bool $hasEmail = false,
        public ?string $phone = null,
        public bool $hasPhone = false,
        public ?string $avatar = null,
        public bool $hasAvatar = false,
        public ?string $password = null,
        public bool $hasPassword = false,
        public ?int $status = null,
        public bool $hasStatus = false,
        public ?array $roleIds = null,
        public bool $hasRoleIds = false
    ) {}

    /** 由请求数组构造命令，按键是否存在设置对应 has* 标志位。 */
    public static function fromArray(array $data): self
    {
        return new self(
            username: self::nullableString($data, 'username'),
            hasUsername: array_key_exists('username', $data),
            realname: self::nullableString($data, 'realname'),
            hasRealname: array_key_exists('realname', $data),
            email: self::nullableString($data, 'email'),
            hasEmail: array_key_exists('email', $data),
            phone: self::nullableString($data, 'phone'),
            hasPhone: array_key_exists('phone', $data),
            avatar: self::nullableString($data, 'avatar'),
            hasAvatar: array_key_exists('avatar', $data),
            password: self::nullableString($data, 'password'),
            hasPassword: array_key_exists('password', $data),
            status: self::nullableInt($data, 'status'),
            hasStatus: array_key_exists('status', $data),
            roleIds: array_key_exists('role_ids', $data) ? array_map('intval', $data['role_ids'] ?? []) : null,
            hasRoleIds: array_key_exists('role_ids', $data)
        );
    }
}
