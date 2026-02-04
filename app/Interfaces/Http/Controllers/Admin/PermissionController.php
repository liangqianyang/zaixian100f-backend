<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Admin;

use App\Application\System\Services\PermissionService;
use App\Domain\System\Entities\Permission as PermissionEntity;
use App\Domain\System\Repositories\MenuRepositoryInterface;
use App\Shared\Attributes\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 权限管理控制器
 */
class PermissionController extends BaseController
{
    /** @var array<int, string> 菜单名称缓存 */
    private array $menuNameCache = [];

    public function __construct(
        private PermissionService $permissionService,
        private MenuRepositoryInterface $menuRepository
    ) {
    }

    /**
     * 权限列表
     */
    #[Permission(code: 'system:permission:list', name: '权限列表', menuCode: 'system_permission')]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['name', 'code', 'menu_id', 'status']);
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 15);

        $result = $this->permissionService->paginate($filters, $page, $perPage);

        // 预加载菜单名称
        $this->preloadMenuNames($result['data']);

        $data = array_map(fn($permission) => $this->formatPermission($permission), $result['data']);

        return $this->paginate($data, $result['total'], $page, $perPage);
    }

    /**
     * 所有启用权限
     */
    #[Permission(code: 'system:permission:all', name: '所有启用权限', menuCode: 'system_permission')]
    public function all(): JsonResponse
    {
        $permissions = $this->permissionService->findAllEnabled();

        $data = array_map(fn($permission) => $this->formatPermission($permission), $permissions);

        return $this->success($data);
    }

    /**
     * 权限详情
     */
    #[Permission(code: 'system:permission:show', name: '权限详情', menuCode: 'system_permission')]
    public function show(int $id): JsonResponse
    {
        $permission = $this->permissionService->findById($id);

        if ($permission === null) {
            return $this->error('权限不存在', 404);
        }

        return $this->success($this->formatPermission($permission));
    }

    /**
     * 创建权限
     */
    #[Permission(code: 'system:permission:create', name: '创建权限', menuCode: 'system_permission', type: 1)]
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:50',
            'code' => 'required|string|max:100',
            'menu_id' => 'nullable|integer',
            'description' => 'nullable|string|max:200',
            'type' => 'nullable|integer|in:1,2',
            'path' => 'nullable|string|max:200',
            'method' => 'nullable|string|max:10',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        try {
            $permission = $this->permissionService->create($request->all());
            return $this->success($this->formatPermission($permission), '创建成功');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 更新权限
     */
    #[Permission(code: 'system:permission:update', name: '更新权限', menuCode: 'system_permission', type: 1)]
    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'name' => 'nullable|string|max:50',
            'code' => 'nullable|string|max:100',
            'menu_id' => 'nullable|integer',
            'description' => 'nullable|string|max:200',
            'type' => 'nullable|integer|in:1,2',
            'path' => 'nullable|string|max:200',
            'method' => 'nullable|string|max:10',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        try {
            $permission = $this->permissionService->update($id, $request->all());
            return $this->success($this->formatPermission($permission), '更新成功');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 删除权限
     */
    #[Permission(code: 'system:permission:delete', name: '删除权限', menuCode: 'system_permission', type: 1)]
    public function destroy(int $id): JsonResponse
    {
        try {
            $result = $this->permissionService->delete($id);

            if (!$result) {
                return $this->error('删除失败');
            }

            return $this->success(null, '删除成功');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 格式化权限数据
     *
     * @return array<string, mixed>
     */
    private function formatPermission(PermissionEntity $permission): array
    {
        $menuId = $permission->getMenuId()->getValue();

        return [
            'id' => $permission->getId()?->getValue(),
            'name' => $permission->getName(),
            'code' => $permission->getCode(),
            'menu_id' => $menuId,
            'menu_name' => $this->menuNameCache[$menuId] ?? '',
            'description' => $permission->getDescription(),
            'type' => $permission->getType(),
            'path' => $permission->getPath(),
            'method' => $permission->getMethod(),
            'sort' => $permission->getSort(),
            'status' => $permission->getStatus()->getValue(),
            'created_at' => $permission->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $permission->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * 预加载菜单名称
     *
     * @param PermissionEntity[] $permissions
     */
    private function preloadMenuNames(array $permissions): void
    {
        $menuIds = array_unique(array_filter(
            array_map(fn($p) => $p->getMenuId()->getValue(), $permissions)
        ));

        if (empty($menuIds)) {
            return;
        }

        $menus = $this->menuRepository->findByIds($menuIds);
        foreach ($menus as $menu) {
            $this->menuNameCache[$menu->getId()->getValue()] = $menu->getName();
        }
    }
}
