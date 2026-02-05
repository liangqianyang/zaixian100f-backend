<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Controllers;

use Modules\System\Application\Services\PermissionService;
use Modules\System\Domain\Entities\Permission as PermissionEntity;
use Modules\System\Domain\Repositories\MenuRepositoryInterface;
use Modules\System\Interfaces\Requests\StorePermissionRequest;
use Modules\System\Interfaces\Requests\UpdatePermissionRequest;
use Modules\System\Interfaces\Resources\Admin\PermissionResource;
use Modules\System\Shared\Attributes\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * 权限管理控制器
 */
class PermissionController extends BaseController
{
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
        Log::channel('daily')->info('写入 daily channel');
        $filters = $request->only(['name', 'code', 'menu_id', 'status']);
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 15);

        $result = $this->permissionService->paginate($filters, $page, $perPage);

        // 预加载菜单名称
        $menuNameCache = $this->buildMenuNameCache($result['data']);

        $data = array_map(
            fn($permission) => (new PermissionResource($permission))
                ->setMenuNameCache($menuNameCache),
            $result['data']
        );

        return $this->paginate($data, $result['total'], $page, $perPage);
    }

    /**
     * 所有启用权限
     */
    #[Permission(code: 'system:permission:all', name: '所有启用权限', menuCode: 'system_permission')]
    public function all(Request $request): JsonResponse
    {
        $permissions = $this->permissionService->findAllEnabled();

        $data = array_map(
            fn($permission) => new PermissionResource($permission),
            $permissions
        );

        return $this->success($data);
    }

    /**
     * 权限详情
     */
    #[Permission(code: 'system:permission:show', name: '权限详情', menuCode: 'system_permission')]
    public function show(Request $request, int $id): JsonResponse
    {
        $permission = $this->permissionService->findById($id);

        if ($permission === null) {
            return $this->error('权限不存在', httpStatus: 404);
        }

        return $this->success(new PermissionResource($permission));
    }

    /**
     * 创建权限
     */
    #[Permission(code: 'system:permission:create', name: '创建权限', menuCode: 'system_permission', type: 1)]
    public function store(StorePermissionRequest $request): JsonResponse
    {
        try {
            $permission = $this->permissionService->create($request->all());
            return $this->success(new PermissionResource($permission), '创建成功');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 更新权限
     */
    #[Permission(code: 'system:permission:update', name: '更新权限', menuCode: 'system_permission', type: 1)]
    public function update(UpdatePermissionRequest $request, int $id): JsonResponse
    {
        try {
            $permission = $this->permissionService->update($id, $request->all());
            return $this->success(new PermissionResource($permission), '更新成功');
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
     * 构建菜单名称缓存
     *
     * @param PermissionEntity[] $permissions
     * @return array<int, string>
     */
    private function buildMenuNameCache(array $permissions): array
    {
        $menuIds = array_unique(array_filter(
            array_map(fn($p) => $p->getMenuId()->getValue(), $permissions)
        ));

        if (empty($menuIds)) {
            return [];
        }

        $cache = [];
        $menus = $this->menuRepository->findByIds($menuIds);
        foreach ($menus as $menu) {
            $cache[$menu->getId()->getValue()] = $menu->getName();
        }

        return $cache;
    }
}
