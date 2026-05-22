<?php

declare(strict_types=1);

namespace Modules\System\Application\Commands;

use Modules\System\Domain\Entities\Permission;
use Modules\System\Domain\ValueObjects\Status;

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

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) $data['name'],
            code: (string) $data['code'],
            menuId: (int) ($data['menu_id'] ?? 0),
            description: (string) ($data['description'] ?? ''),
            type: (int) ($data['type'] ?? Permission::TYPE_API),
            path: (string) ($data['path'] ?? ''),
            method: strtoupper((string) ($data['method'] ?? '')),
            sort: (int) ($data['sort'] ?? 0),
            status: (int) ($data['status'] ?? Status::ENABLED)
        );
    }
}
