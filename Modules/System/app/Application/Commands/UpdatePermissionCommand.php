<?php

declare(strict_types=1);

namespace Modules\System\Application\Commands;

readonly class UpdatePermissionCommand
{
    public function __construct(
        public ?string $name = null,
        public bool $hasName = false,
        public ?string $code = null,
        public bool $hasCode = false,
        public ?int $menuId = null,
        public bool $hasMenuId = false,
        public ?string $description = null,
        public bool $hasDescription = false,
        public ?int $type = null,
        public bool $hasType = false,
        public ?string $path = null,
        public bool $hasPath = false,
        public ?string $method = null,
        public bool $hasMethod = false,
        public ?int $sort = null,
        public bool $hasSort = false,
        public ?int $status = null,
        public bool $hasStatus = false
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $method = self::nullableString($data, 'method');

        return new self(
            name: self::nullableString($data, 'name'),
            hasName: array_key_exists('name', $data),
            code: self::nullableString($data, 'code'),
            hasCode: array_key_exists('code', $data),
            menuId: array_key_exists('menu_id', $data) && $data['menu_id'] !== null ? (int) $data['menu_id'] : null,
            hasMenuId: array_key_exists('menu_id', $data),
            description: self::nullableString($data, 'description'),
            hasDescription: array_key_exists('description', $data),
            type: array_key_exists('type', $data) && $data['type'] !== null ? (int) $data['type'] : null,
            hasType: array_key_exists('type', $data),
            path: self::nullableString($data, 'path'),
            hasPath: array_key_exists('path', $data),
            method: $method === null ? null : strtoupper($method),
            hasMethod: array_key_exists('method', $data),
            sort: array_key_exists('sort', $data) && $data['sort'] !== null ? (int) $data['sort'] : null,
            hasSort: array_key_exists('sort', $data),
            status: array_key_exists('status', $data) && $data['status'] !== null ? (int) $data['status'] : null,
            hasStatus: array_key_exists('status', $data)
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
