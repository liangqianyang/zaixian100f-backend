<?php

declare(strict_types=1);

namespace Modules\System\Application\Commands;

use Modules\System\Application\Commands\Concerns\ParsesNullableFields;

/**
 * 更新权限命令。
 * 每个字段配 has* 标志位，支持部分更新。
 */
readonly class UpdatePermissionCommand
{
    use ParsesNullableFields;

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

    /** 由请求数组构造命令，按键是否存在设置对应 has* 标志位；method 统一大写。 */
    public static function fromArray(array $data): self
    {
        $method = self::nullableString($data, 'method');

        return new self(
            name: self::nullableString($data, 'name'),
            hasName: array_key_exists('name', $data),
            code: self::nullableString($data, 'code'),
            hasCode: array_key_exists('code', $data),
            menuId: self::nullableInt($data, 'menu_id'),
            hasMenuId: array_key_exists('menu_id', $data),
            description: self::nullableString($data, 'description'),
            hasDescription: array_key_exists('description', $data),
            type: self::nullableInt($data, 'type'),
            hasType: array_key_exists('type', $data),
            path: self::nullableString($data, 'path'),
            hasPath: array_key_exists('path', $data),
            // HTTP 方法统一大写存储，便于后续匹配
            method: $method === null ? null : strtoupper($method),
            hasMethod: array_key_exists('method', $data),
            sort: self::nullableInt($data, 'sort'),
            hasSort: array_key_exists('sort', $data),
            status: self::nullableInt($data, 'status'),
            hasStatus: array_key_exists('status', $data)
        );
    }
}
