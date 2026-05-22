<?php

declare(strict_types=1);

namespace Modules\System\Domain\Repositories;

use Modules\System\Domain\Entities\AdminUser;

/**
 * 后台用户仓储接口
 */
interface AdminUserRepositoryInterface
{
    /**
     * 根据ID查找用户
     */
    public function findById(int $id): ?AdminUser;

    /**
     * 根据用户名查找用户
     */
    public function findByUsername(string $username): ?AdminUser;

    /**
     * 保存用户
     */
    public function save(AdminUser $user): AdminUser;

    /**
     * 删除用户
     */
    public function delete(int $id): bool;

    /**
     * 分页查询用户列表
     *
     * @param  array<string, mixed>  $filters
     * @return array{data: AdminUser[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array;

    /**
     * 检查用户名是否存在
     */
    public function existsByUsername(string $username, ?int $excludeId = null): bool;

    /**
     * 为用户分配角色
     *
     * @param  array<int>  $roleIds
     */
    public function assignRoles(int $userId, array $roleIds): void;

    /**
     * 获取用户的角色ID列表
     *
     * @return array<int>
     */
    public function getRoleIds(int $userId): array;
}
