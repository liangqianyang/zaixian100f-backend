<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Admin;

use App\Application\System\Services\MenuService;
use App\Domain\System\Entities\Menu;
use App\Shared\Attributes\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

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
    #[OA\Get(
        path: '/api/admin/menus',
        summary: '菜单列表',
        security: [['BearerAuth' => []]],
        tags: ['菜单管理'],
        parameters: [
            new OA\Parameter(name: 'name', in: 'query', description: '菜单名称筛选', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'code', in: 'query', description: '菜单编码筛选', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'status', in: 'query', description: '状态筛选', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'page', in: 'query', description: '页码', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', description: '每页数量', schema: new OA\Schema(type: 'integer', default: 15)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: '成功',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'code', type: 'integer', example: 0),
                        new OA\Property(property: 'message', type: 'string', example: '成功'),
                        new OA\Property(
                            property: 'data',
                            properties: [
                                new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object')),
                                new OA\Property(property: 'total', type: 'integer', example: 100),
                                new OA\Property(property: 'page', type: 'integer', example: 1),
                                new OA\Property(property: 'per_page', type: 'integer', example: 15),
                            ],
                            type: 'object'
                        ),
                    ]
                )
            ),
        ]
    )]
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
    #[OA\Get(
        path: '/api/admin/menus/tree',
        summary: '菜单树',
        security: [['BearerAuth' => []]],
        tags: ['菜单管理'],
        responses: [
            new OA\Response(
                response: 200,
                description: '成功',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'code', type: 'integer', example: 0),
                        new OA\Property(property: 'message', type: 'string', example: '成功'),
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object')),
                    ]
                )
            ),
        ]
    )]
    #[Permission(code: 'system:menu:tree', name: '菜单树', menuCode: 'system_menu')]
    public function tree(): JsonResponse
    {
        $tree = $this->menuService->getTree();

        return $this->success($this->formatMenuTree($tree));
    }

    /**
     * 菜单详情
     */
    #[OA\Get(
        path: '/api/admin/menus/{id}',
        summary: '菜单详情',
        security: [['BearerAuth' => []]],
        tags: ['菜单管理'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', description: '菜单ID', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: '成功',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'code', type: 'integer', example: 0),
                        new OA\Property(property: 'message', type: 'string', example: '成功'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
        ]
    )]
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
    #[OA\Post(
        path: '/api/admin/menus',
        summary: '创建菜单',
        security: [['BearerAuth' => []]],
        tags: ['菜单管理'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['code', 'name'],
                properties: [
                    new OA\Property(property: 'code', type: 'string', example: 'system_user', description: '菜单编码'),
                    new OA\Property(property: 'name', type: 'string', example: '用户管理', description: '菜单名称'),
                    new OA\Property(property: 'parent_id', type: 'integer', example: 0, description: '父级ID'),
                    new OA\Property(property: 'type', type: 'integer', example: 1, description: '类型 1菜单 2iframe 3按钮'),
                    new OA\Property(property: 'route_name', type: 'string', example: 'SystemUser', description: '路由名称'),
                    new OA\Property(property: 'path', type: 'string', example: '/system/user', description: '路由路径'),
                    new OA\Property(property: 'component', type: 'string', example: 'system/user/index', description: '组件路径'),
                    new OA\Property(property: 'redirect', type: 'string', example: '', description: '路由重定向'),
                    new OA\Property(property: 'icon', type: 'string', example: 'user', description: '菜单图标'),
                    new OA\Property(property: 'right_icon', type: 'string', example: '', description: '右侧图标'),
                    new OA\Property(property: 'enter_transition', type: 'string', example: '', description: '进场动画'),
                    new OA\Property(property: 'leave_transition', type: 'string', example: '', description: '离场动画'),
                    new OA\Property(property: 'active_menu', type: 'string', example: '', description: '菜单激活路径'),
                    new OA\Property(property: 'is_show', type: 'boolean', example: true, description: '是否显示菜单'),
                    new OA\Property(property: 'show_parent', type: 'boolean', example: true, description: '是否显示父级菜单'),
                    new OA\Property(property: 'is_cache', type: 'boolean', example: false, description: '是否缓存页面'),
                    new OA\Property(property: 'is_tab', type: 'boolean', example: true, description: '是否显示标签页'),
                    new OA\Property(property: 'is_affix', type: 'boolean', example: false, description: '是否固定标签页'),
                    new OA\Property(property: 'iframe_url', type: 'string', example: '', description: 'iframe链接地址'),
                    new OA\Property(property: 'iframe_loading', type: 'boolean', example: true, description: 'iframe加载动画'),
                    new OA\Property(property: 'sort', type: 'integer', example: 99, description: '排序'),
                    new OA\Property(property: 'status', type: 'integer', example: 1, description: '状态 1启用 0禁用'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: '创建成功',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'code', type: 'integer', example: 0),
                        new OA\Property(property: 'message', type: 'string', example: '创建成功'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
        ]
    )]
    #[Permission(code: 'system:menu:create', name: '创建菜单', menuCode: 'system_menu', type: 2)]
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'required|string|max:50',
            'name' => 'required|string|max:50',
            'parent_id' => 'nullable|integer',
            'type' => 'nullable|integer|in:1,2,3',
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
    #[OA\Put(
        path: '/api/admin/menus/{id}',
        summary: '更新菜单',
        security: [['BearerAuth' => []]],
        tags: ['菜单管理'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', description: '菜单ID', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'code', type: 'string', example: 'system_user', description: '菜单编码'),
                    new OA\Property(property: 'name', type: 'string', example: '用户管理', description: '菜单名称'),
                    new OA\Property(property: 'parent_id', type: 'integer', example: 0, description: '父级ID'),
                    new OA\Property(property: 'type', type: 'integer', example: 1, description: '类型 1菜单 2iframe 3按钮'),
                    new OA\Property(property: 'route_name', type: 'string', example: 'SystemUser', description: '路由名称'),
                    new OA\Property(property: 'path', type: 'string', example: '/system/user', description: '路由路径'),
                    new OA\Property(property: 'component', type: 'string', example: 'system/user/index', description: '组件路径'),
                    new OA\Property(property: 'redirect', type: 'string', example: '', description: '路由重定向'),
                    new OA\Property(property: 'icon', type: 'string', example: 'user', description: '菜单图标'),
                    new OA\Property(property: 'right_icon', type: 'string', example: '', description: '右侧图标'),
                    new OA\Property(property: 'enter_transition', type: 'string', example: '', description: '进场动画'),
                    new OA\Property(property: 'leave_transition', type: 'string', example: '', description: '离场动画'),
                    new OA\Property(property: 'active_menu', type: 'string', example: '', description: '菜单激活路径'),
                    new OA\Property(property: 'is_show', type: 'boolean', example: true, description: '是否显示菜单'),
                    new OA\Property(property: 'show_parent', type: 'boolean', example: true, description: '是否显示父级菜单'),
                    new OA\Property(property: 'is_cache', type: 'boolean', example: false, description: '是否缓存页面'),
                    new OA\Property(property: 'is_tab', type: 'boolean', example: true, description: '是否显示标签页'),
                    new OA\Property(property: 'is_affix', type: 'boolean', example: false, description: '是否固定标签页'),
                    new OA\Property(property: 'iframe_url', type: 'string', example: '', description: 'iframe链接地址'),
                    new OA\Property(property: 'iframe_loading', type: 'boolean', example: true, description: 'iframe加载动画'),
                    new OA\Property(property: 'sort', type: 'integer', example: 99, description: '排序'),
                    new OA\Property(property: 'status', type: 'integer', example: 1, description: '状态 1启用 0禁用'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: '更新成功',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'code', type: 'integer', example: 0),
                        new OA\Property(property: 'message', type: 'string', example: '更新成功'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
        ]
    )]
    #[Permission(code: 'system:menu:update', name: '更新菜单', menuCode: 'system_menu', type: 2)]
    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'code' => 'nullable|string|max:50',
            'name' => 'nullable|string|max:50',
            'parent_id' => 'nullable|integer',
            'type' => 'nullable|integer|in:1,2,3',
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
    #[OA\Delete(
        path: '/api/admin/menus/{id}',
        summary: '删除菜单',
        security: [['BearerAuth' => []]],
        tags: ['菜单管理'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', description: '菜单ID', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: '删除成功',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'code', type: 'integer', example: 0),
                        new OA\Property(property: 'message', type: 'string', example: '删除成功'),
                    ]
                )
            ),
        ]
    )]
    #[Permission(code: 'system:menu:delete', name: '删除菜单', menuCode: 'system_menu', type: 2)]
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
