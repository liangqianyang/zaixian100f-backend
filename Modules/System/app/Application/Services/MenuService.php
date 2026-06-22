<?php

declare(strict_types=1);

namespace Modules\System\Application\Services;

use Modules\System\Application\Commands\CreateMenuCommand;
use Modules\System\Application\Commands\UpdateMenuCommand;
use Modules\System\Domain\Entities\Menu;
use Modules\System\Domain\Repositories\MenuRepositoryInterface;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\Status;
use Shared\Application\DTOs\RequestActorInfo;
use Shared\Application\Services\Concerns\RecordsOperationLog;
use Shared\Application\Services\OperationLogService;
use Shared\Application\Transactions\TransactionManagerInterface;
use Shared\Domain\Exceptions\BusinessException;
use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;
use Shared\Domain\Exceptions\WarningException;
use Shared\Domain\OperationLogs\OperationAction;

/**
 * 菜单应用服务：编排菜单的增删改与菜单树查询，记录操作日志。
 */
readonly class MenuService
{
    use RecordsOperationLog;

    public function __construct(
        private MenuRepositoryInterface $menuRepository,
        private TransactionManagerInterface $transactionManager,
        private OperationLogService $operationLogService
    ) {}

    /**
     * 创建菜单：校验编码唯一后落库并记录日志。
     */
    public function create(CreateMenuCommand $command, ?RequestActorInfo $requestInfo = null): Menu
    {
        return $this->transactionManager->run(function () use ($command, $requestInfo): Menu {
            if ($this->menuRepository->existsByCode($command->code)) {
                throw BusinessException::alreadyExists('菜单编码已存在');
            }

            $menu = new Menu(
                $command->code,
                $command->name,
                new MenuId($command->parentId),
                $command->type,
                $command->routeName,
                $command->path,
                $command->component,
                $command->redirect,
                $command->icon,
                $command->rightIcon,
                $command->enterTransition,
                $command->leaveTransition,
                $command->activeMenu,
                $command->isShow,
                $command->showParent,
                $command->isCache,
                $command->isTab,
                $command->isAffix,
                $command->iframeUrl,
                $command->iframeLoading,
                $command->sort,
                new Status($command->status)
            );

            $menu = $this->menuRepository->save($menu);
            $this->recordOperationLog(OperationAction::CREATE, null, $menu, $requestInfo);

            return $menu;
        });
    }

    /**
     * 更新菜单：按 has* 标志位部分更新字段，记录前后差异。
     */
    public function update(int $id, UpdateMenuCommand $command, ?RequestActorInfo $requestInfo = null): Menu
    {
        return $this->transactionManager->run(function () use ($id, $command, $requestInfo): Menu {
            $before = $this->menuRepository->findById($id);
            if ($before === null) {
                throw BusinessException::notFound('菜单不存在');
            }

            $menu = clone $before;

            if ($command->hasCode && $command->code !== null && $this->menuRepository->existsByCode($command->code, $id)) {
                throw BusinessException::alreadyExists('菜单编码已存在');
            }

            if ($command->hasCode) {
                $menu->setCode($command->code ?? '');
            }

            if ($command->hasName) {
                $menu->setName($command->name ?? '');
            }

            if ($command->hasParentId && $command->parentId !== null) {
                $menu->setParentId(new MenuId($command->parentId));
            }

            if ($command->hasType && $command->type !== null) {
                $menu->setType($command->type);
            }

            if ($command->hasRouteName) {
                $menu->setRouteName($command->routeName ?? '');
            }

            if ($command->hasPath) {
                $menu->setPath($command->path ?? '');
            }

            if ($command->hasComponent) {
                $menu->setComponent($command->component ?? '');
            }

            if ($command->hasRedirect) {
                $menu->setRedirect($command->redirect ?? '');
            }

            if ($command->hasIcon) {
                $menu->setIcon($command->icon ?? '');
            }

            if ($command->hasRightIcon) {
                $menu->setRightIcon($command->rightIcon ?? '');
            }

            if ($command->hasEnterTransition) {
                $menu->setEnterTransition($command->enterTransition ?? '');
            }

            if ($command->hasLeaveTransition) {
                $menu->setLeaveTransition($command->leaveTransition ?? '');
            }

            if ($command->hasActiveMenu) {
                $menu->setActiveMenu($command->activeMenu ?? '');
            }

            if ($command->hasIsShow && $command->isShow !== null) {
                $menu->setIsShow($command->isShow);
            }

            if ($command->hasShowParent && $command->showParent !== null) {
                $menu->setShowParent($command->showParent);
            }

            if ($command->hasIsCache && $command->isCache !== null) {
                $menu->setIsCache($command->isCache);
            }

            if ($command->hasIsTab && $command->isTab !== null) {
                $menu->setIsTab($command->isTab);
            }

            if ($command->hasIsAffix && $command->isAffix !== null) {
                $menu->setIsAffix($command->isAffix);
            }

            if ($command->hasIframeUrl) {
                $menu->setIframeUrl($command->iframeUrl ?? '');
            }

            if ($command->hasIframeLoading && $command->iframeLoading !== null) {
                $menu->setIframeLoading($command->iframeLoading);
            }

            if ($command->hasSort && $command->sort !== null) {
                $menu->setSort($command->sort);
            }

            if ($command->hasStatus && $command->status !== null) {
                $menu->applyStatus($command->status);
            }

            $menu = $this->menuRepository->save($menu);
            $this->recordOperationLog(OperationAction::UPDATE, $before, $menu, $requestInfo);

            return $menu;
        });
    }

    /**
     * 删除菜单：存在子菜单时拒绝删除（返回警告），删除成功后记录日志。
     */
    public function delete(int $id, ?RequestActorInfo $requestInfo = null): bool
    {
        return $this->transactionManager->run(function () use ($id, $requestInfo): bool {
            $before = $this->menuRepository->findById($id);
            if ($before === null) {
                throw BusinessException::notFound('菜单不存在');
            }

            // 存在子菜单时禁止删除，避免产生孤立节点
            if ($this->menuRepository->hasChildren($id)) {
                throw new WarningException(SystemErrorCode::OPERATION_FAILED, '该菜单下有子菜单，无法删除');
            }

            $deleted = $this->menuRepository->delete($id);
            if ($deleted) {
                $this->recordOperationLog(OperationAction::DELETE, $before, null, $requestInfo);
            }

            return $deleted;
        });
    }

    /** 按主键查找菜单（直查仓储，返回实体或 null）。 */
    public function findById(int $id): ?Menu
    {
        return $this->menuRepository->findById($id);
    }

    /**
     * 获取启用状态的完整菜单树（含父子层级）。
     *
     * @return Menu[]
     */
    public function getTree(): array
    {
        return $this->menuRepository->getTree();
    }

    /**
     * 分页查询菜单列表。
     *
     * @param  array<string, mixed>  $filters
     * @return array{data: Menu[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        return $this->menuRepository->paginate($filters, $page, $perPage);
    }

    /** 提供 RecordsOperationLog 所需的操作日志服务实例。 */
    protected function getOperationLogService(): OperationLogService
    {
        return $this->operationLogService;
    }
}
