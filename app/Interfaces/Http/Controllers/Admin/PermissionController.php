<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Admin;

use App\Application\System\Services\PermissionService;
use App\Domain\System\Entities\Permission as PermissionEntity;
use App\Domain\System\Repositories\MenuRepositoryInterface;
use App\Shared\Attributes\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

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
    #[OA\Get(
        path: '/api/admin/permissions',
        summary: '权限列表',
        security: [['BearerAuth' => []]],
        tags: ['权限管理'],
        parameters: [
            new OA\Parameter(name: 'name', in: 'query', description: '权限名称筛选', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'code', in: 'query', description: '权限编码筛选', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'menu_id', in: 'query', description: '菜单ID筛选', schema: new OA\Schema(type: 'integer')),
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
    #[OA\Get(
        path: '/api/admin/permissions/all',
        summary: '所有启用权限',
        security: [['BearerAuth' => []]],
        tags: ['权限管理'],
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
    #[OA\Get(
        path: '/api/admin/permissions/{id}',
        summary: '权限详情',
        security: [['BearerAuth' => []]],
        tags: ['权限管理'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', description: '权限ID', required: true, schema: new OA\Schema(type: 'integer')),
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
    #[OA\Post(
        path: '/api/admin/permissions',
        summary: '创建权限',
        security: [['BearerAuth' => []]],
        tags: ['权限管理'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'code'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: '用户列表', description: '权限名称'),
                    new OA\Property(property: 'code', type: 'string', example: 'system:user:list', description: '权限编码'),
                    new OA\Property(property: 'menu_id', type: 'integer', example: 1, description: '所属菜单ID'),
                    new OA\Property(property: 'description', type: 'string', example: '查看用户列表', description: '描述'),
                    new OA\Property(property: 'type', type: 'integer', example: 1, description: '类型 1API权限 2按钮权限'),
                    new OA\Property(property: 'path', type: 'string', example: '/api/admin/users', description: 'API路径'),
                    new OA\Property(property: 'method', type: 'string', example: 'GET', description: '请求方法'),
                    new OA\Property(property: 'sort', type: 'integer', example: 0, description: '排序'),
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
    #[OA\Put(
        path: '/api/admin/permissions/{id}',
        summary: '更新权限',
        security: [['BearerAuth' => []]],
        tags: ['权限管理'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', description: '权限ID', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: '用户列表', description: '权限名称'),
                    new OA\Property(property: 'code', type: 'string', example: 'system:user:list', description: '权限编码'),
                    new OA\Property(property: 'menu_id', type: 'integer', example: 1, description: '所属菜单ID'),
                    new OA\Property(property: 'description', type: 'string', example: '查看用户列表', description: '描述'),
                    new OA\Property(property: 'type', type: 'integer', example: 1, description: '类型 1API权限 2按钮权限'),
                    new OA\Property(property: 'path', type: 'string', example: '/api/admin/users', description: 'API路径'),
                    new OA\Property(property: 'method', type: 'string', example: 'GET', description: '请求方法'),
                    new OA\Property(property: 'sort', type: 'integer', example: 0, description: '排序'),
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
    #[OA\Delete(
        path: '/api/admin/permissions/{id}',
        summary: '删除权限',
        security: [['BearerAuth' => []]],
        tags: ['权限管理'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', description: '权限ID', required: true, schema: new OA\Schema(type: 'integer')),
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
