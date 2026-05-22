<?php

declare(strict_types=1);

namespace Modules\System\Application\Services;

use Modules\System\Application\Commands\CreateRoleCommand;
use Modules\System\Application\Commands\UpdateRoleCommand;
use Modules\System\Application\Ports\Outbound\PolicySynchronizerInterface;
use Modules\System\Domain\Entities\Role;
use Modules\System\Domain\Repositories\RoleRepositoryInterface;
use Modules\System\Domain\ValueObjects\Status;
use Shared\Application\Transactions\TransactionManagerInterface;
use Shared\Domain\Exceptions\BusinessException;

/**
 * 角色应用服务
 */
readonly class RoleService
{
    public function __construct(
        private RoleRepositoryInterface $roleRepository,
        private PolicySynchronizerInterface $policySynchronizer,
        private TransactionManagerInterface $transactionManager
    ) {}

    /**
     * 创建角色
     */
    public function create(CreateRoleCommand $command): Role
    {
        return $this->transactionManager->run(function () use ($command): Role {
            $role = new Role(
                $command->name,
                $command->description,
                $command->sort,
                new Status($command->status)
            );

            $role = $this->roleRepository->save($role);

            // 分配权限
            if ($command->permissionIds !== [] && $role->getId() !== null) {
                $roleId = $role->getId()->getValue();
                $permissionIds = $command->permissionIds;
                $this->roleRepository->assignPermissions($roleId, $permissionIds);
                $this->policySynchronizer->syncRolePermissions($roleId, $permissionIds);
            }

            return $role;
        });
    }

    /**
     * 更新角色
     */
    public function update(int $id, UpdateRoleCommand $command): Role
    {
        return $this->transactionManager->run(function () use ($id, $command): Role {
            $role = $this->roleRepository->findById($id);
            if ($role === null) {
                throw BusinessException::notFound('角色不存在');
            }

            if ($command->hasName) {
                $role->setName($command->name ?? '');
            }

            if ($command->hasDescription) {
                $role->setDescription($command->description ?? '');
            }

            if ($command->hasSort && $command->sort !== null) {
                $role->setSort($command->sort);
            }

            if ($command->hasStatus && $command->status !== null) {
                if ($command->status === Status::ENABLED) {
                    $role->enable();
                } else {
                    $role->disable();
                }
            }

            $role = $this->roleRepository->save($role);

            // 更新权限
            if ($command->hasPermissionIds && $command->permissionIds !== null && $role->getId() !== null) {
                $roleId = $role->getId()->getValue();
                $permissionIds = $command->permissionIds;
                $this->roleRepository->assignPermissions($roleId, $permissionIds);
                $this->policySynchronizer->syncRolePermissions($roleId, $permissionIds);
            }

            return $role;
        });
    }

    /**
     * 删除角色
     */
    public function delete(int $id): bool
    {
        return $this->transactionManager->run(function () use ($id): bool {
            $deleted = $this->roleRepository->delete($id);
            if ($deleted) {
                $this->policySynchronizer->clearRolePermissions($id);
            }

            return $deleted;
        });
    }

    /**
     * 获取角色详情
     */
    public function findById(int $id): ?Role
    {
        return $this->roleRepository->findById($id);
    }

    /**
     * 分页查询角色
     *
     * @param  array<string, mixed>  $filters
     * @return array{data: Role[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        return $this->roleRepository->paginate($filters, $page, $perPage);
    }

    /**
     * 获取所有启用的角色
     *
     * @return Role[]
     */
    public function findAllEnabled(): array
    {
        return $this->roleRepository->findAllEnabled();
    }
}
