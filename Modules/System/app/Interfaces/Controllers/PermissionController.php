<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\System\Application\Commands\CreatePermissionCommand;
use Modules\System\Application\Commands\UpdatePermissionCommand;
use Modules\System\Application\Services\PermissionService;
use Modules\System\Interfaces\Requests\StorePermissionRequest;
use Modules\System\Interfaces\Requests\UpdatePermissionRequest;
use Modules\System\Interfaces\Resources\Admin\PermissionResource;
use Shared\Application\Services\OperationLogService;
use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;
use Shared\Domain\OperationLogs\OperationAction;
use Shared\Interfaces\Attributes\Permission;
use Shared\Interfaces\Controllers\Concerns\ResolvesRequestActorInfo;

/**
 * 权限管理控制器
 */
class PermissionController extends BaseController
{
    use ResolvesRequestActorInfo;

    public function __construct(
        private readonly PermissionService $permissionService,
        private readonly OperationLogService $operationLogService
    ) {}

    /**
     * 权限列表
     */
    #[Permission(code: 'system:permission:list', name: '权限列表', menuCode: 'system:permission')]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['name', 'code', 'menu_id', 'status']);
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 15);

        $result = $this->permissionService->paginateWithMenuNames($filters, $page, $perPage);

        $data = array_map(
            fn ($permission) => (new PermissionResource($permission))
                ->setMenuNameCache($result['menu_name_cache']),
            $result['data']
        );

        return $this->paginate($data, $result['total'], $page, $perPage);
    }

    /**
     * 所有启用权限
     */
    #[Permission(code: 'system:permission:all', name: '所有启用权限', menuCode: 'system:permission')]
    public function all(Request $request): JsonResponse
    {
        $permissions = $this->permissionService->findAllEnabled();

        $data = array_map(
            fn ($permission) => new PermissionResource($permission),
            $permissions
        );

        return $this->success($data);
    }

    /**
     * 权限详情
     */
    #[Permission(code: 'system:permission:show', name: '权限详情', menuCode: 'system:permission')]
    public function show(Request $request, int $id): JsonResponse
    {
        $permission = $this->permissionService->findById($id);

        if ($permission === null) {
            return $this->error(SystemErrorCode::DATA_NOT_FOUND, '权限不存在', httpStatus: 404);
        }

        return $this->success(new PermissionResource($permission));
    }

    /**
     * 创建权限
     */
    #[Permission(code: 'system:permission:create', name: '创建权限', menuCode: 'system:permission')]
    public function store(StorePermissionRequest $request): JsonResponse
    {
        try {
            $permission = $this->permissionService->create(CreatePermissionCommand::fromArray($request->validated()));
            $this->operationLogService->recordSubjectChange(
                OperationAction::CREATE,
                null,
                $permission,
                $this->requestActorInfo($request)
            );

            return $this->success(new PermissionResource($permission), '创建成功');
        } catch (\InvalidArgumentException $e) {
            return $this->invalidArgumentError($e);
        }
    }

    /**
     * 更新权限
     */
    #[Permission(code: 'system:permission:update', name: '更新权限', menuCode: 'system:permission')]
    public function update(UpdatePermissionRequest $request, int $id): JsonResponse
    {
        $before = $this->permissionService->findById($id);
        if ($before === null) {
            return $this->error(SystemErrorCode::DATA_NOT_FOUND, '权限不存在', httpStatus: 404);
        }

        try {
            $permission = $this->permissionService->update($id, UpdatePermissionCommand::fromArray($request->validated()));
            $this->operationLogService->recordSubjectChange(
                OperationAction::UPDATE,
                $before,
                $permission,
                $this->requestActorInfo($request)
            );

            return $this->success(new PermissionResource($permission), '更新成功');
        } catch (\InvalidArgumentException $e) {
            return $this->invalidArgumentError($e);
        }
    }

    /**
     * 删除权限
     */
    #[Permission(code: 'system:permission:delete', name: '删除权限', menuCode: 'system:permission')]
    public function destroy(Request $request, int $id): JsonResponse
    {
        $before = $this->permissionService->findById($id);
        if ($before === null) {
            return $this->error(SystemErrorCode::DATA_NOT_FOUND, '权限不存在', httpStatus: 404);
        }

        try {
            $result = $this->permissionService->delete($id);

            if (! $result) {
                return $this->error(SystemErrorCode::OPERATION_FAILED, '删除失败');
            }

            $this->operationLogService->recordSubjectChange(
                OperationAction::DELETE,
                $before,
                null,
                $this->requestActorInfo($request)
            );

            return $this->success(null, '删除成功');
        } catch (\InvalidArgumentException $e) {
            return $this->invalidArgumentError($e);
        }
    }
}
