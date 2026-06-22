<?php

declare(strict_types=1);

namespace Modules\System\Application\Commands;

use Modules\System\Domain\Entities\Permission;
use Modules\System\Domain\ValueObjects\Status;

/** 创建权限命令。 */
readonly class CreatePermissionCommand
{
    public function __construct(
        public string $name,
        public string $code,
        public int $menuId = 0,
        public string $description = '',
        public int $type = Permission::TYPE_API,
        public string $path = '',
        public string $method = '',
        public int $sort = 0,
        public int $status = Status::ENABLED
    ) {}

    /** 由请求数组构造命令，缺失字段使用默认值；method 统一大写。 */
    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) $data['name'],
            code: (string) $data['code'],
            menuId: (int) ($data['menu_id'] ?? 0),
            description: (string) ($data['description'] ?? ''),
            type: (int) ($data['type'] ?? Permission::TYPE_API),
            path: (string) ($data['path'] ?? ''),
            // HTTP 方法统一大写存储，便于后续匹配
            method: strtoupper((string) ($data['method'] ?? '')),
            sort: (int) ($data['sort'] ?? 0),
            status: (int) ($data['status'] ?? Status::ENABLED)
        );
    }
}
