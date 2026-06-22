<?php

declare(strict_types=1);

namespace Modules\System\Application\Commands;

use Modules\System\Domain\ValueObjects\Status;

/** 创建角色命令。 */
readonly class CreateRoleCommand
{
    /**
     * @param  array<int>  $permissionIds  关联的权限 id 列表
     */
    public function __construct(
        public string $name,
        public string $description = '',
        public int $sort = 0,
        public int $status = Status::ENABLED,
        public array $permissionIds = []
    ) {}

    /** 由请求数组构造命令，缺失字段使用默认值。 */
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
