<?php

declare(strict_types=1);

namespace Modules\System\Application\Commands;

use Modules\System\Application\Commands\Concerns\ParsesNullableFields;

/**
 * 更新角色命令。
 * 每个字段配 has* 标志位，支持部分更新。
 */
readonly class UpdateRoleCommand
{
    use ParsesNullableFields;

    /**
     * @param  array<int>|null  $permissionIds  权限 id 列表，null 表示不更新
     */
    public function __construct(
        public ?string $name = null,
        public bool $hasName = false,
        public ?string $description = null,
        public bool $hasDescription = false,
        public ?int $sort = null,
        public bool $hasSort = false,
        public ?int $status = null,
        public bool $hasStatus = false,
        public ?array $permissionIds = null,
        public bool $hasPermissionIds = false
    ) {}

    /** 由请求数组构造命令，按键是否存在设置对应 has* 标志位。 */
    public static function fromArray(array $data): self
    {
        return new self(
            name: self::nullableString($data, 'name'),
            hasName: array_key_exists('name', $data),
            description: self::nullableString($data, 'description'),
            hasDescription: array_key_exists('description', $data),
            sort: self::nullableInt($data, 'sort'),
            hasSort: array_key_exists('sort', $data),
            status: self::nullableInt($data, 'status'),
            hasStatus: array_key_exists('status', $data),
            permissionIds: array_key_exists('permission_ids', $data) ? array_map('intval', $data['permission_ids'] ?? []) : null,
            hasPermissionIds: array_key_exists('permission_ids', $data)
        );
    }
}
