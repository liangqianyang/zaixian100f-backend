<?php

declare(strict_types=1);

namespace Modules\System\Application\Services;

use Modules\System\Domain\Entities\AdminUser;
use Modules\System\Domain\Repositories\AdminUserRepositoryInterface;
use Modules\System\Domain\ValueObjects\Password;
use Modules\System\Domain\ValueObjects\Email;
use Modules\System\Domain\ValueObjects\Phone;
use Modules\System\Domain\ValueObjects\Status;

/**
 * 后台用户应用服务
 */
class AdminUserService
{
    public function __construct(
        private AdminUserRepositoryInterface $adminUserRepository
    ) {
    }

    /**
     * 创建用户
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): AdminUser
    {
        if ($this->adminUserRepository->existsByUsername($data['username'])) {
            throw new \InvalidArgumentException('用户名已存在');
        }

        $user = new AdminUser(
            $data['username'],
            Password::fromPlainText($data['password']),
            $data['realname'] ?? '',
            new Email($data['email'] ?? ''),
            new Phone($data['phone'] ?? ''),
            $data['avatar'] ?? '',
            new Status($data['status'] ?? Status::ENABLED)
        );

        $user = $this->adminUserRepository->save($user);

        // 分配角色
        if (!empty($data['role_ids']) && $user->getId() !== null) {
            $this->adminUserRepository->assignRoles($user->getId()->getValue(), $data['role_ids']);
        }

        return $user;
    }

    /**
     * 更新用户
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): AdminUser
    {
        $user = $this->adminUserRepository->findById($id);
        if ($user === null) {
            throw new \InvalidArgumentException('用户不存在');
        }

        if (isset($data['username']) && $this->adminUserRepository->existsByUsername($data['username'], $id)) {
            throw new \InvalidArgumentException('用户名已存在');
        }

        if (isset($data['realname'])) {
            $user->setRealname($data['realname']);
        }

        if (isset($data['email'])) {
            $user->setEmail(new Email($data['email']));
        }

        if (isset($data['phone'])) {
            $user->setPhone(new Phone($data['phone']));
        }

        if (isset($data['avatar'])) {
            $user->setAvatar($data['avatar']);
        }

        if (isset($data['password']) && $data['password'] !== '') {
            $user->changePassword(Password::fromPlainText($data['password']));
        }

        if (isset($data['status'])) {
            if ($data['status'] === Status::ENABLED) {
                $user->enable();
            } else {
                $user->disable();
            }
        }

        $user = $this->adminUserRepository->save($user);

        // 更新角色
        if (isset($data['role_ids']) && $user->getId() !== null) {
            $this->adminUserRepository->assignRoles($user->getId()->getValue(), $data['role_ids']);
        }

        return $user;
    }

    /**
     * 删除用户
     */
    public function delete(int $id): bool
    {
        return $this->adminUserRepository->delete($id);
    }

    /**
     * 获取用户详情
     */
    public function findById(int $id): ?AdminUser
    {
        return $this->adminUserRepository->findById($id);
    }

    /**
     * 分页查询用户
     *
     * @param array<string, mixed> $filters
     * @return array{data: AdminUser[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        return $this->adminUserRepository->paginate($filters, $page, $perPage);
    }
}
