<?php

declare(strict_types=1);

namespace Modules\System\Application\Services;

use Modules\System\Application\Commands\CreatePermissionCommand;
use Modules\System\Application\Commands\UpdatePermissionCommand;
use Modules\System\Domain\Entities\Permission;
use Modules\System\Domain\Repositories\MenuRepositoryInterface;
use Modules\System\Domain\Repositories\PermissionRepositoryInterface;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\Status;
use Shared\Application\DTOs\RequestActorInfo;
use Shared\Application\Services\Concerns\RecordsOperationLog;
use Shared\Application\Services\OperationLogService;
use Shared\Application\Transactions\TransactionManagerInterface;
use Shared\Domain\Exceptions\BusinessException;
use Shared\Domain\OperationLogs\OperationAction;

/**
 * 权限应用服务：编排权限的增删改与查询，并提供菜单名称缓存。
 */
readonly class PermissionService
{
    use RecordsOperationLog;

    public function __construct(
        private PermissionRepositoryInterface $permissionRepository,
        private MenuRepositoryInterface $menuRepository,
        private TransactionManagerInterface $transactionManager,
        private OperationLogService $operationLogService
    ) {}

    /**
     * 创建权限：校验编码唯一后落库并记录日志。
     */
    public function create(CreatePermissionCommand $command, ?RequestActorInfo $requestInfo = null): Permission
    {
        return $this->transactionManager->run(function () use ($command, $requestInfo): Permission {
            if ($this->permissionRepository->existsByCode($command->code)) {
                throw BusinessException::alreadyExists('权限编码已存在');
            }

            $permission = new Permission(
                $command->name,
                $command->code,
                new MenuId($command->menuId),
                $command->description,
                $command->type,
                $command->path,
                $command->method,
                $command->sort,
                new Status($command->status)
            );

            $permission = $this->permissionRepository->save($permission);
            $this->recordOperationLog(OperationAction::CREATE, null, $permission, $requestInfo);

            return $permission;
        });
    }

    /**
     * 更新权限：按 has* 标志位部分更新字段，记录前后差异。
     */
    public function update(int $id, UpdatePermissionCommand $command, ?RequestActorInfo $requestInfo = null): Permission
    {
        return $this->transactionManager->run(function () use ($id, $command, $requestInfo): Permission {
            $before = $this->permissionRepository->findById($id);
            if ($before === null) {
                throw BusinessException::notFound('权限不存在');
            }

            $permission = clone $before;

            if ($command->hasCode && $command->code !== null && $this->permissionRepository->existsByCode($command->code, $id)) {
                throw BusinessException::alreadyExists('权限编码已存在');
            }

            if ($command->hasName) {
                $permission->setName($command->name ?? '');
            }

            if ($command->hasCode) {
                $permission->setCode($command->code ?? '');
            }

            if ($command->hasMenuId && $command->menuId !== null) {
                $permission->setMenuId(new MenuId($command->menuId));
            }

            if ($command->hasDescription) {
                $permission->setDescription($command->description ?? '');
            }

            if ($command->hasType && $command->type !== null) {
                $permission->setType($command->type);
            }

            if ($command->hasPath) {
                $permission->setPath($command->path ?? '');
            }

            if ($command->hasMethod) {
                $permission->setMethod($command->method ?? '');
            }

            if ($command->hasSort && $command->sort !== null) {
                $permission->setSort($command->sort);
            }

            if ($command->hasStatus && $command->status !== null) {
                $permission->applyStatus($command->status);
            }

            $permission = $this->permissionRepository->save($permission);
            $this->recordOperationLog(OperationAction::UPDATE, $before, $permission, $requestInfo);

            return $permission;
        });
    }

    /**
     * 删除权限：删除成功后记录日志（仓储会顺带清理角色-权限关联）。
     */
    public function delete(int $id, ?RequestActorInfo $requestInfo = null): bool
    {
        return $this->transactionManager->run(function () use ($id, $requestInfo): bool {
            $before = $this->permissionRepository->findById($id);
            if ($before === null) {
                throw BusinessException::notFound('权限不存在');
            }

            $deleted = $this->permissionRepository->delete($id);
            if ($deleted) {
                $this->recordOperationLog(OperationAction::DELETE, $before, null, $requestInfo);
            }

            return $deleted;
        });
    }

    /** 按主键查找权限（直查仓储，返回实体或 null）。 */
    public function findById(int $id): ?Permission
    {
        return $this->permissionRepository->findById($id);
    }

    /**
     * 分页查询权限列表。
     *
     * @param  array<string, mixed>  $filters
     * @return array{data: Permission[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        return $this->permissionRepository->paginate($filters, $page, $perPage);
    }

    /**
     * 分页查询权限，并附带本次结果涉及的菜单 id→名称 缓存，避免前端逐条反查菜单名。
     *
     * @param  array<string, mixed>  $filters
     * @return array{data: Permission[], total: int, menu_name_cache: array<int, string>}
     */
    public function paginateWithMenuNames(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $result = $this->paginate($filters, $page, $perPage);

        return [
            'data' => $result['data'],
            'total' => $result['total'],
            'menu_name_cache' => $this->buildMenuNameCache($result['data']),
        ];
    }

    /**
     * 获取所有启用状态的权限。
     *
     * @return Permission[]
     */
    public function findAllEnabled(): array
    {
        return $this->permissionRepository->findAllEnabled();
    }

    /**
     * 由当前页权限收集菜单 id，批量查询菜单名组装成 id→name 映射。
     *
     * @param  Permission[]  $permissions
     * @return array<int, string>
     */
    private function buildMenuNameCache(array $permissions): array
    {
        $menuIds = array_unique(array_filter(
            array_map(fn (Permission $permission) => $permission->getMenuId()->getValue(), $permissions)
        ));

        if (empty($menuIds)) {
            return [];
        }

        $cache = [];
        foreach ($this->menuRepository->findByIds($menuIds) as $menu) {
            $menuId = $menu->getId();
            if ($menuId !== null) {
                $cache[$menuId->getValue()] = $menu->getName();
            }
        }

        return $cache;
    }

    /** 提供 RecordsOperationLog 所需的操作日志服务实例。 */
    protected function getOperationLogService(): OperationLogService
    {
        return $this->operationLogService;
    }
}
