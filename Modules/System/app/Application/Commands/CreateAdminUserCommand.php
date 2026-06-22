<?php

declare(strict_types=1);

namespace Modules\System\Application\Commands;

use Modules\System\Domain\ValueObjects\Status;

/** 创建后台用户命令。 */
readonly class CreateAdminUserCommand
{
    /**
     * @param  array<int>  $roleIds  关联的角色 id 列表
     */
    public function __construct(
        public string $username,
        public string $password,
        public string $realname = '',
        public string $email = '',
        public string $phone = '',
        public string $avatar = '',
        public int $status = Status::ENABLED,
        public array $roleIds = []
    ) {}

    /** 由请求数组构造命令，缺失字段使用默认值。 */
    public static function fromArray(array $data): self
    {
        return new self(
            username: (string) $data['username'],
            password: (string) $data['password'],
            realname: (string) ($data['realname'] ?? ''),
            email: (string) ($data['email'] ?? ''),
            phone: (string) ($data['phone'] ?? ''),
            avatar: (string) ($data['avatar'] ?? ''),
            status: (int) ($data['status'] ?? Status::ENABLED),
            roleIds: array_map('intval', $data['role_ids'] ?? [])
        );
    }
}
