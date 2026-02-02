<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Admin;

use App\Application\System\Services\AdminUserService;
use App\Shared\Attributes\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 后台用户控制器
 */
class AdminUserController extends BaseController
{
    public function __construct(
        private AdminUserService $adminUserService
    ) {
    }

    /**
     * 用户列表
     */
    #[Permission(code: 'system:admin_user:list', name: '用户列表', menuCode: 'system_admin_user')]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['username', 'realname', 'status']);
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 15);

        $result = $this->adminUserService->paginate($filters, $page, $perPage);

        $data = array_map(fn($user) => $this->formatUser($user), $result['data']);

        return $this->paginate($data, $result['total'], $page, $perPage);
    }

    /**
     * 用户详情
     */
    #[Permission(code: 'system:admin_user:show', name: '用户详情', menuCode: 'system_admin_user')]
    public function show(int $id): JsonResponse
    {
        $user = $this->adminUserService->findById($id);

        if ($user === null) {
            return $this->error('用户不存在', 404);
        }

        return $this->success($this->formatUser($user));
    }

    /**
     * 创建用户
     */
    #[Permission(code: 'system:admin_user:create', name: '创建用户', menuCode: 'system_admin_user', type: 2)]
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'username' => 'required|string|max:50',
            'password' => 'required|string|min:6',
            'realname' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'phone' => 'nullable|string|max:20',
            'status' => 'nullable|integer|in:0,1',
            'role_ids' => 'nullable|array',
        ]);

        try {
            $user = $this->adminUserService->create($request->all());
            return $this->success($this->formatUser($user), '创建成功');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 更新用户
     */
    #[Permission(code: 'system:admin_user:update', name: '更新用户', menuCode: 'system_admin_user', type: 2)]
    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'realname' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:6',
            'status' => 'nullable|integer|in:0,1',
            'role_ids' => 'nullable|array',
        ]);

        try {
            $user = $this->adminUserService->update($id, $request->all());
            return $this->success($this->formatUser($user), '更新成功');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 删除用户
     */
    #[Permission(code: 'system:admin_user:delete', name: '删除用户', menuCode: 'system_admin_user', type: 2)]
    public function destroy(int $id): JsonResponse
    {
        $result = $this->adminUserService->delete($id);

        if (!$result) {
            return $this->error('删除失败');
        }

        return $this->success(null, '删除成功');
    }

    /**
     * 格式化用户数据
     *
     * @return array<string, mixed>
     */
    private function formatUser(\App\Domain\System\Entities\AdminUser $user): array
    {
        return [
            'id' => $user->getId()?->getValue(),
            'username' => $user->getUsername(),
            'realname' => $user->getRealname(),
            'email' => $user->getEmail()->getValue(),
            'phone' => $user->getPhone()->getValue(),
            'avatar' => $user->getAvatar(),
            'status' => $user->getStatus()->getValue(),
            'role_ids' => $user->getRoleIds(),
            'created_at' => $user->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $user->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}
