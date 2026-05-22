<?php

declare(strict_types=1);

namespace Modules\System\Application\Commands;

readonly class UpdateAdminUserCommand
{
    /**
     * @param  array<int>|null  $roleIds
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

    /**
     * @param  array<string, mixed>  $data
     */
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
            status: array_key_exists('status', $data) && $data['status'] !== null ? (int) $data['status'] : null,
            hasStatus: array_key_exists('status', $data),
            roleIds: array_key_exists('role_ids', $data) ? array_map('intval', $data['role_ids'] ?? []) : null,
            hasRoleIds: array_key_exists('role_ids', $data)
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function nullableString(array $data, string $key): ?string
    {
        if (! array_key_exists($key, $data)) {
            return null;
        }

        return $data[$key] === null ? '' : (string) $data[$key];
    }
}
