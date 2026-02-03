<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Admin;

use App\Application\System\Services\RoleService;
use App\Domain\System\Entities\Role;
use App\Shared\Attributes\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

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
    #[OA\Get(
        path: '/api/admin/roles',
        summary: '角色列表',
        security: [['BearerAuth' => []]],
        tags: ['角色管理'],
        parameters: [
            new OA\Parameter(name: 'name', in: 'query', description: '角色名称筛选', schema: new OA\Schema(type: 'string')),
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
    #[OA\Get(
        path: '/api/admin/roles/all',
        summary: '所有启用角色',
        security: [['BearerAuth' => []]],
        tags: ['角色管理'],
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
    #[OA\Get(
        path: '/api/admin/roles/{id}',
        summary: '角色详情',
        security: [['BearerAuth' => []]],
        tags: ['角色管理'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', description: '角色ID', required: true, schema: new OA\Schema(type: 'integer')),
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
    #[OA\Post(
        path: '/api/admin/roles',
        summary: '创建角色',
        security: [['BearerAuth' => []]],
        tags: ['角色管理'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: '管理员', description: '角色名称'),
                    new OA\Property(property: 'description', type: 'string', example: '系统管理员', description: '描述'),
                    new OA\Property(property: 'sort', type: 'integer', example: 0, description: '排序'),
                    new OA\Property(property: 'status', type: 'integer', example: 1, description: '状态 1启用 0禁用'),
                    new OA\Property(property: 'permission_ids', type: 'array', items: new OA\Items(type: 'integer'), example: [1, 2], description: '权限ID列表'),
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
    #[OA\Put(
        path: '/api/admin/roles/{id}',
        summary: '更新角色',
        security: [['BearerAuth' => []]],
        tags: ['角色管理'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', description: '角色ID', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: '管理员', description: '角色名称'),
                    new OA\Property(property: 'description', type: 'string', example: '系统管理员', description: '描述'),
                    new OA\Property(property: 'sort', type: 'integer', example: 0, description: '排序'),
                    new OA\Property(property: 'status', type: 'integer', example: 1, description: '状态 1启用 0禁用'),
                    new OA\Property(property: 'permission_ids', type: 'array', items: new OA\Items(type: 'integer'), example: [1, 2], description: '权限ID列表'),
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
    #[OA\Delete(
        path: '/api/admin/roles/{id}',
        summary: '删除角色',
        security: [['BearerAuth' => []]],
        tags: ['角色管理'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', description: '角色ID', required: true, schema: new OA\Schema(type: 'integer')),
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
