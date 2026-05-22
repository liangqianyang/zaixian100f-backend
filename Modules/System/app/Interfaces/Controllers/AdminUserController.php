<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\System\Application\Commands\CreateAdminUserCommand;
use Modules\System\Application\Commands\UpdateAdminUserCommand;
use Modules\System\Application\Services\AdminUserService;
use Modules\System\Interfaces\Requests\StoreAdminUserRequest;
use Modules\System\Interfaces\Requests\UpdateAdminUserRequest;
use Modules\System\Interfaces\Resources\Admin\AdminUserResource;
use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;
use Shared\Interfaces\Attributes\Permission;
use Shared\Interfaces\Controllers\Concerns\ResolvesRequestActorInfo;

/**
 * 后台用户控制器
 */
class AdminUserController extends BaseController
{
    use ResolvesRequestActorInfo;

    public function __construct(
        private readonly AdminUserService $adminUserService
    ) {}

    /**
     * 用户列表
     */
    #[Permission(code: 'system:admin_user:list', name: '用户列表', menuCode: 'system:user')]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['username', 'realname', 'status']);
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 15);

        $result = $this->adminUserService->paginate($filters, $page, $perPage);

        $data = array_map(
            fn ($user) => new AdminUserResource($user),
            $result['data']
        );

        return $this->paginate($data, $result['total'], $page, $perPage);
    }

    /**
     * 用户详情
     */
    #[Permission(code: 'system:admin_user:show', name: '用户详情', menuCode: 'system:user')]
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $this->adminUserService->findById($id);

        if ($user === null) {
            return $this->error(SystemErrorCode::DATA_NOT_FOUND, '用户不存在', httpStatus: 404);
        }

        return $this->success(new AdminUserResource($user));
    }

    /**
     * 创建用户
     */
    #[Permission(code: 'system:admin_user:create', name: '创建用户', menuCode: 'system:user')]
    public function store(StoreAdminUserRequest $request): JsonResponse
    {
        $user = $this->adminUserService->create(
            CreateAdminUserCommand::fromArray($request->validated()),
            $this->requestActorInfo($request)
        );

        return $this->success(new AdminUserResource($user), '创建成功');
    }

    /**
     * 更新用户
     */
    #[Permission(code: 'system:admin_user:update', name: '更新用户', menuCode: 'system:user')]
    public function update(UpdateAdminUserRequest $request, int $id): JsonResponse
    {
        $user = $this->adminUserService->update(
            $id,
            UpdateAdminUserCommand::fromArray($request->validated()),
            $this->requestActorInfo($request)
        );

        return $this->success(new AdminUserResource($user), '更新成功');
    }

    /**
     * 删除用户
     */
    #[Permission(code: 'system:admin_user:delete', name: '删除用户', menuCode: 'system:user')]
    public function destroy(Request $request, int $id): JsonResponse
    {
        $result = $this->adminUserService->delete($id, $this->requestActorInfo($request));

        if (! $result) {
            return $this->error(SystemErrorCode::OPERATION_FAILED, '删除失败');
        }

        return $this->success(null, '删除成功');
    }
}
