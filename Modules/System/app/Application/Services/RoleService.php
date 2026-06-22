<?php

declare(strict_types=1);

namespace Modules\System\Application\Services;

use Modules\System\Application\Commands\CreateRoleCommand;
use Modules\System\Application\Commands\UpdateRoleCommand;
use Modules\System\Application\Ports\Outbound\PolicySynchronizerInterface;
use Modules\System\Domain\Entities\Role;
use Modules\System\Domain\Repositories\RoleRepositoryInterface;
use Modules\System\Domain\ValueObjects\Status;
use Shared\Application\DTOs\RequestActorInfo;
use Shared\Application\Services\Concerns\RecordsOperationLog;
use Shared\Application\Services\OperationLogService;
use Shared\Application\Transactions\TransactionManagerInterface;
use Shared\Domain\Exceptions\BusinessException;
use Shared\Domain\OperationLogs\OperationAction;

/**
 * 角色应用服务：编排角色的增删改、权限分配与授权策略同步。
 */
readonly class RoleService
{
    use RecordsOperationLog;

    public function __construct(
        private RoleRepositoryInterface $roleRepository,
        private PolicySynchronizerInterface $policySynchronizer,
        private TransactionManagerInterface $transactionManager,
        private OperationLogService $operationLogService
    ) {}

    /**
     * 创建角色：落库后分配权限并同步授权策略，记录操作日志。
     */
    public function create(CreateRoleCommand $command, ?RequestActorInfo $requestInfo = null): Role
    {
        return $this->transactionManager->run(function () use ($command, $requestInfo): Role {
            $role = new Role(
                $command->name,
                $command->description,
                $command->sort,
                new Status($command->status)
            );

            $role = $this->roleRepository->save($role);

            // 仅当指定权限时才建立关联，避免空数组误清空已有权限
            if ($command->permissionIds !== [] && $role->getId() !== null) {
                $roleId = $role->getId()->getValue();
                $permissionIds = $command->permissionIds;
                $this->roleRepository->assignPermissions($roleId, $permissionIds);
                $this->policySynchronizer->syncRolePermissions($roleId, $permissionIds);
                $role->setPermissionIds($permissionIds);
            }

            $this->recordOperationLog(OperationAction::CREATE, null, $role, $requestInfo);

            return $role;
        });
    }

    /**
     * 更新角色：按 has* 标志位部分更新字段，权限变更后同步授权策略，记录前后差异。
     */
    public function update(int $id, UpdateRoleCommand $command, ?RequestActorInfo $requestInfo = null): Role
    {
        return $this->transactionManager->run(function () use ($id, $command, $requestInfo): Role {
            $before = $this->roleRepository->findById($id);
            if ($before === null) {
                throw BusinessException::notFound('角色不存在');
            }

            $role = clone $before;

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
                $role->applyStatus($command->status);
            }

            $role = $this->roleRepository->save($role);

            if ($command->hasPermissionIds && $command->permissionIds !== null && $role->getId() !== null) {
                $roleId = $role->getId()->getValue();
                $permissionIds = $command->permissionIds;
                $this->roleRepository->assignPermissions($roleId, $permissionIds);
                $this->policySynchronizer->syncRolePermissions($roleId, $permissionIds);
                $role->setPermissionIds($permissionIds);
            }

            $this->recordOperationLog(OperationAction::UPDATE, $before, $role, $requestInfo);

            return $role;
        });
    }

    /**
     * 删除角色：删除后清除其在授权策略中的权限关联，并记录删除日志。
     */
    public function delete(int $id, ?RequestActorInfo $requestInfo = null): bool
    {
        return $this->transactionManager->run(function () use ($id, $requestInfo): bool {
            $before = $this->roleRepository->findById($id);
            if ($before === null) {
                throw BusinessException::notFound('角色不存在');
            }

            $deleted = $this->roleRepository->delete($id);
            if ($deleted) {
                $this->policySynchronizer->clearRolePermissions($id);
                $this->recordOperationLog(OperationAction::DELETE, $before, null, $requestInfo);
            }

            return $deleted;
        });
    }

    /** 按主键查找角色（直查仓储，返回实体或 null）。 */
    public function findById(int $id): ?Role
    {
        return $this->roleRepository->findById($id);
    }

    /**
     * 分页查询角色列表。
     *
     * @param  array<string, mixed>  $filters
     * @return array{data: Role[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        return $this->roleRepository->paginate($filters, $page, $perPage);
    }

    /**
     * 获取所有启用状态的角色（供角色下拉选择等场景）。
     *
     * @return Role[]
     */
    public function findAllEnabled(): array
    {
        return $this->roleRepository->findAllEnabled();
    }

    /** 提供 RecordsOperationLog 所需的操作日志服务实例。 */
    protected function getOperationLogService(): OperationLogService
    {
        return $this->operationLogService;
    }
}
