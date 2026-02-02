<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Admin;

use App\Application\System\Services\AdminUserService;
use App\Shared\Attributes\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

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
    #[OA\Get(
        path: '/api/admin/admin-users',
        summary: '用户列表',
        security: [['BearerAuth' => []]],
        tags: ['用户管理'],
        parameters: [
            new OA\Parameter(name: 'username', in: 'query', description: '用户名筛选', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'realname', in: 'query', description: '真实姓名筛选', schema: new OA\Schema(type: 'string')),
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
                                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/AdminUser')),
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
    #[OA\Post(
        path: '/api/admin/admin-users',
        summary: '创建用户',
        security: [['BearerAuth' => []]],
        tags: ['用户管理'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['username', 'password'],
                properties: [
                    new OA\Property(property: 'username', type: 'string', example: 'test_user', description: '用户名'),
                    new OA\Property(property: 'password', type: 'string', example: '123456', description: '密码'),
                    new OA\Property(property: 'realname', type: 'string', example: '测试用户', description: '真实姓名'),
                    new OA\Property(property: 'email', type: 'string', example: 'test@example.com', description: '邮箱'),
                    new OA\Property(property: 'phone', type: 'string', example: '13800138001', description: '手机号'),
                    new OA\Property(property: 'status', type: 'integer', example: 1, description: '状态 1启用 0禁用'),
                    new OA\Property(property: 'role_ids', type: 'array', items: new OA\Items(type: 'integer'), example: [1], description: '角色ID列表'),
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
                        new OA\Property(property: 'data', ref: '#/components/schemas/AdminUser'),
                    ]
                )
            ),
        ]
    )]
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
