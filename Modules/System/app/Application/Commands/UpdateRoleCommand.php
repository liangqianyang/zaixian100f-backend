<?php

declare(strict_types=1);

namespace Modules\System\Application\Commands;

use Modules\System\Application\Commands\Concerns\ParsesNullableFields;

readonly class UpdateRoleCommand
{
    use ParsesNullableFields;

    /**
     * @param  array<int>|null  $permissionIds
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

    /**
     * @param  array<string, mixed>  $data
     */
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
