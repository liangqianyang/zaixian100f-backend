<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Admin;

use App\Application\System\Services\MenuService;
use App\Domain\System\Entities\Menu;
use App\Shared\Attributes\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 菜单管理控制器
 */
class MenuController extends BaseController
{
    public function __construct(
        private MenuService $menuService
    ) {
    }

    /**
     * 菜单列表
     */
    #[Permission(code: 'system:menu:list', name: '菜单列表', menuCode: 'system_menu')]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['name', 'code', 'status']);
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 15);

        $result = $this->menuService->paginate($filters, $page, $perPage);

        $data = array_map(fn($menu) => $this->formatMenu($menu), $result['data']);

        return $this->paginate($data, $result['total'], $page, $perPage);
    }

    /**
     * 菜单树
     */
    #[Permission(code: 'system:menu:tree', name: '菜单树', menuCode: 'system_menu')]
    public function tree(): JsonResponse
    {
        $tree = $this->menuService->getTree();

        return $this->success($this->formatMenuTree($tree));
    }

    /**
     * 菜单详情
     */
    #[Permission(code: 'system:menu:show', name: '菜单详情', menuCode: 'system_menu')]
    public function show(int $id): JsonResponse
    {
        $menu = $this->menuService->findById($id);

        if ($menu === null) {
            return $this->error('菜单不存在', 404);
        }

        return $this->success($this->formatMenu($menu));
    }

    /**
     * 创建菜单
     */
    #[Permission(code: 'system:menu:create', name: '创建菜单', menuCode: 'system_menu', type: 1)]
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'required|string|max:50',
            'name' => 'required|string|max:50',
            'parent_id' => 'nullable|integer',
            'type' => 'nullable|integer|in:1,2',
            'route_name' => 'nullable|string|max:100',
            'path' => 'nullable|string|max:255',
            'component' => 'nullable|string|max:255',
            'redirect' => 'nullable|string|max:255',
            'icon' => 'nullable|string|max:100',
            'right_icon' => 'nullable|string|max:100',
            'enter_transition' => 'nullable|string|max:50',
            'leave_transition' => 'nullable|string|max:50',
            'active_menu' => 'nullable|string|max:255',
            'is_show' => 'nullable|boolean',
            'show_parent' => 'nullable|boolean',
            'is_cache' => 'nullable|boolean',
            'is_tab' => 'nullable|boolean',
            'is_affix' => 'nullable|boolean',
            'iframe_url' => 'nullable|string|max:500',
            'iframe_loading' => 'nullable|boolean',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        try {
            $menu = $this->menuService->create($request->all());
            return $this->success($this->formatMenu($menu), '创建成功');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 更新菜单
     */
    #[Permission(code: 'system:menu:update', name: '更新菜单', menuCode: 'system_menu', type: 1)]
    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'code' => 'nullable|string|max:50',
            'name' => 'nullable|string|max:50',
            'parent_id' => 'nullable|integer',
            'type' => 'nullable|integer|in:1,2',
            'route_name' => 'nullable|string|max:100',
            'path' => 'nullable|string|max:255',
            'component' => 'nullable|string|max:255',
            'redirect' => 'nullable|string|max:255',
            'icon' => 'nullable|string|max:100',
            'right_icon' => 'nullable|string|max:100',
            'enter_transition' => 'nullable|string|max:50',
            'leave_transition' => 'nullable|string|max:50',
            'active_menu' => 'nullable|string|max:255',
            'is_show' => 'nullable|boolean',
            'show_parent' => 'nullable|boolean',
            'is_cache' => 'nullable|boolean',
            'is_tab' => 'nullable|boolean',
            'is_affix' => 'nullable|boolean',
            'iframe_url' => 'nullable|string|max:500',
            'iframe_loading' => 'nullable|boolean',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ]);

        try {
            $menu = $this->menuService->update($id, $request->all());
            return $this->success($this->formatMenu($menu), '更新成功');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 删除菜单
     */
    #[Permission(code: 'system:menu:delete', name: '删除菜单', menuCode: 'system_menu', type: 1)]
    public function destroy(int $id): JsonResponse
    {
        try {
            $result = $this->menuService->delete($id);

            if (!$result) {
                return $this->error('删除失败');
            }

            return $this->success(null, '删除成功');
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * 格式化菜单数据
     *
     * @return array<string, mixed>
     */
    private function formatMenu(Menu $menu): array
    {
        return [
            'id' => $menu->getId()?->getValue(),
            'code' => $menu->getCode(),
            'name' => $menu->getName(),
            'parent_id' => $menu->getParentId()->getValue(),
            'type' => $menu->getType(),
            'route_name' => $menu->getRouteName(),
            'path' => $menu->getPath(),
            'component' => $menu->getComponent(),
            'redirect' => $menu->getRedirect(),
            'icon' => $menu->getIcon(),
            'right_icon' => $menu->getRightIcon(),
            'enter_transition' => $menu->getEnterTransition(),
            'leave_transition' => $menu->getLeaveTransition(),
            'active_menu' => $menu->getActiveMenu(),
            'is_show' => $menu->getIsShow(),
            'show_parent' => $menu->getShowParent(),
            'is_cache' => $menu->getIsCache(),
            'is_tab' => $menu->getIsTab(),
            'is_affix' => $menu->getIsAffix(),
            'iframe_url' => $menu->getIframeUrl(),
            'iframe_loading' => $menu->getIframeLoading(),
            'sort' => $menu->getSort(),
            'status' => $menu->getStatus()->getValue(),
            'created_at' => $menu->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $menu->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * 格式化菜单树数据（递归）
     *
     * @param Menu[] $menus
     * @return array<array<string, mixed>>
     */
    private function formatMenuTree(array $menus): array
    {
        $result = [];
        foreach ($menus as $menu) {
            $item = $this->formatMenu($menu);
            $item['children'] = $this->formatMenuTree($menu->getChildren());
            $result[] = $item;
        }
        return $result;
    }
}
