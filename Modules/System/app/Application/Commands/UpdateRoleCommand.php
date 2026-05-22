<?php

declare(strict_types=1);

namespace Modules\System\Application\Commands;

readonly class UpdateRoleCommand
{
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
            sort: array_key_exists('sort', $data) && $data['sort'] !== null ? (int) $data['sort'] : null,
            hasSort: array_key_exists('sort', $data),
            status: array_key_exists('status', $data) && $data['status'] !== null ? (int) $data['status'] : null,
            hasStatus: array_key_exists('status', $data),
            permissionIds: array_key_exists('permission_ids', $data) ? array_map('intval', $data['permission_ids'] ?? []) : null,
            hasPermissionIds: array_key_exists('permission_ids', $data)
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
