<?php

declare(strict_types=1);

namespace Modules\System\Application\Commands;

use Modules\System\Domain\ValueObjects\Status;

readonly class CreateRoleCommand
{
    /**
     * @param  array<int>  $permissionIds
     */
    public function __construct(
        public string $name,
        public string $description = '',
        public int $sort = 0,
        public int $status = Status::ENABLED,
        public array $permissionIds = []
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) $data['name'],
            description: (string) ($data['description'] ?? ''),
            sort: (int) ($data['sort'] ?? 0),
            status: (int) ($data['status'] ?? Status::ENABLED),
            permissionIds: array_map('intval', $data['permission_ids'] ?? [])
        );
    }
}
