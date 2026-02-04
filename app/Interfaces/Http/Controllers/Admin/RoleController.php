<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Admin;

use App\Application\System\Services\RoleService;
use App\Domain\System\Entities\Role;
use App\Shared\Attributes\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 角色管理控制器
 */
class RoleController extends BaseController
{
    public function __construct(
        private RoleService $roleService
    ) {
    }

    /**
     * 角色列表
     */
    #[Permission(code: 'system:role:list', name: '角色列表', menuCode: 'system_role')]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['name', 'status']);
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 15);

        $result = $this->roleService->paginate($filters, $page, $perPage);

        $data = array_map(fn($role) => $this->formatRole($role), $result['data']);

        return $this->paginate($data, $result['total'], $page, $perPage);
    }

    /**
     * 所有启用角色
     */
    #[Permission(code: 'system:role:all', name: '所有启用角色', menuCode: 'system_role')]
    public function all(): JsonResponse
    {
        $roles = $this->roleService->findAllEnabled();

        $data = array_map(fn($role) => $this->formatRole($role), $roles);

        return $this->success($data);
    }

    /**
     * 角色详情
     */
    #[Permission(code: 'system:role:show', name: '角色详情', menuCode: 'system_role')]
    public function show(int $id): JsonResponse
    {
        $role = $this->roleService->findById($id);

        if ($role === null) {
            return $this->error('角色不存在', 404);
        }

        return $this->success($this->formatRole($role));
    }

    /**
     * 创建角色
     */
    #[Permission(code: 'system:role:create', name: '创建角色', menuCode: 'system_role', type: 1)]
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:50',
            'description' => 'nullable|string|max:200',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
            'permission_ids' => 'nullable|array',
        ]);

        try {
            $role = $this->roleService->create($request->all());
            return $this->success($this->formatRole($role), '创建成功');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 更新角色
     */
    #[Permission(code: 'system:role:update', name: '更新角色', menuCode: 'system_role', type: 1)]
    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'name' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:200',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
            'permission_ids' => 'nullable|array',
        ]);

        try {
            $role = $this->roleService->update($id, $request->all());
            return $this->success($this->formatRole($role), '更新成功');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 删除角色
     */
    #[Permission(code: 'system:role:delete', name: '删除角色', menuCode: 'system_role', type: 1)]
    public function destroy(int $id): JsonResponse
    {
        try {
            $result = $this->roleService->delete($id);

            if (!$result) {
                return $this->error('删除失败');
            }

            return $this->success(null, '删除成功');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 格式化角色数据
     *
     * @return array<string, mixed>
     */
    private function formatRole(Role $role): array
    {
        return [
            'id' => $role->getId()?->getValue(),
            'name' => $role->getName(),
            'description' => $role->getDescription(),
            'sort' => $role->getSort(),
            'status' => $role->getStatus()->getValue(),
            'permission_ids' => $role->getPermissionIds(),
            'created_at' => $role->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $role->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}
