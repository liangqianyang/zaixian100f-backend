<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\System\Application\Commands\CreateRoleCommand;
use Modules\System\Application\Commands\UpdateRoleCommand;
use Modules\System\Application\Services\RoleService;
use Modules\System\Interfaces\Requests\StoreRoleRequest;
use Modules\System\Interfaces\Requests\UpdateRoleRequest;
use Modules\System\Interfaces\Resources\Admin\RoleResource;
use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;
use Shared\Interfaces\Attributes\Permission;
use Shared\Interfaces\Controllers\Concerns\ResolvesRequestActorInfo;

/**
 * 角色管理控制器
 */
class RoleController extends BaseController
{
    use ResolvesRequestActorInfo;

    public function __construct(
        private readonly RoleService $roleService
    ) {}

    /**
     * 角色列表
     */
    #[Permission(code: 'system:role:list', name: '角色列表', menuCode: 'system:role')]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['name', 'status']);
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 15);

        $result = $this->roleService->paginate($filters, $page, $perPage);

        $data = array_map(
            fn ($role) => new RoleResource($role),
            $result['data']
        );

        return $this->paginate($data, $result['total'], $page, $perPage);
    }

    /**
     * 所有启用角色
     */
    #[Permission(code: 'system:role:all', name: '所有启用角色', menuCode: 'system:role')]
    public function all(Request $request): JsonResponse
    {
        $roles = $this->roleService->findAllEnabled();

        $data = array_map(
            fn ($role) => new RoleResource($role),
            $roles
        );

        return $this->success($data);
    }

    /**
     * 角色详情
     */
    #[Permission(code: 'system:role:show', name: '角色详情', menuCode: 'system:role')]
    public function show(Request $request, int $id): JsonResponse
    {
        $role = $this->roleService->findById($id);

        if ($role === null) {
            return $this->error(SystemErrorCode::DATA_NOT_FOUND, '角色不存在', httpStatus: 404);
        }

        return $this->success(new RoleResource($role));
    }

    /**
     * 创建角色
     */
    #[Permission(code: 'system:role:create', name: '创建角色', menuCode: 'system:role')]
    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = $this->roleService->create(
            CreateRoleCommand::fromArray($request->validated()),
            $this->requestActorInfo($request)
        );

        return $this->success(new RoleResource($role), '创建成功');
    }

    /**
     * 更新角色
     */
    #[Permission(code: 'system:role:update', name: '更新角色', menuCode: 'system:role')]
    public function update(UpdateRoleRequest $request, int $id): JsonResponse
    {
        $role = $this->roleService->update(
            $id,
            UpdateRoleCommand::fromArray($request->validated()),
            $this->requestActorInfo($request)
        );

        return $this->success(new RoleResource($role), '更新成功');
    }

    /**
     * 删除角色
     */
    #[Permission(code: 'system:role:delete', name: '删除角色', menuCode: 'system:role')]
    public function destroy(Request $request, int $id): JsonResponse
    {
        $result = $this->roleService->delete($id, $this->requestActorInfo($request));

        if (! $result) {
            return $this->error(SystemErrorCode::OPERATION_FAILED, '删除失败');
        }

        return $this->success(null, '删除成功');
    }
}
