<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Admin;

use App\Application\System\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * 认证控制器
 */
class AuthController extends BaseController
{
    public function __construct(
        private AuthService $authService
    ) {
    }

    /**
     * 用户登录
     */
    #[OA\Post(
        path: '/api/admin/login',
        summary: '用户登录',
        tags: ['认证管理'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['username', 'password'],
                properties: [
                    new OA\Property(property: 'username', type: 'string', example: 'admin', description: '用户名'),
                    new OA\Property(property: 'password', type: 'string', example: '123456', description: '密码'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: '登录成功',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'code', type: 'integer', example: 0),
                        new OA\Property(property: 'message', type: 'string', example: '登录成功'),
                        new OA\Property(
                            property: 'data',
                            properties: [
                                new OA\Property(property: 'token', type: 'string', example: 'eyJ0eXAiOiJKV1QiLCJhbGc...'),
                                new OA\Property(property: 'user', ref: '#/components/schemas/AdminUser'),
                                new OA\Property(property: 'menus', type: 'array', items: new OA\Items(type: 'object')),
                                new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(type: 'string')),
                            ],
                            type: 'object'
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, description: '用户名或密码错误'),
        ]
    )]
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $result = $this->authService->login(
            $request->input('username'),
            $request->input('password')
        );

        if ($result === null) {
            return $this->error('用户名或密码错误', 401);
        }

        return $this->success($result, '登录成功');
    }

    /**
     * 退出登录
     */
    #[OA\Post(
        path: '/api/admin/logout',
        summary: '退出登录',
        security: [['BearerAuth' => []]],
        tags: ['认证管理'],
        responses: [
            new OA\Response(
                response: 200,
                description: '退出成功',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'code', type: 'integer', example: 0),
                        new OA\Property(property: 'message', type: 'string', example: '退出成功'),
                    ]
                )
            ),
        ]
    )]
    public function logout(): JsonResponse
    {
        $this->authService->logout();
        return $this->success(null, '退出成功');
    }

    /**
     * 获取当前用户信息
     */
    #[OA\Get(
        path: '/api/admin/me',
        summary: '获取当前用户信息',
        security: [['BearerAuth' => []]],
        tags: ['认证管理'],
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
                                new OA\Property(property: 'user', ref: '#/components/schemas/AdminUser'),
                                new OA\Property(property: 'menus', type: 'array', items: new OA\Items(type: 'object')),
                                new OA\Property(property: 'permissions', type: 'array', items: new OA\Items(type: 'string')),
                            ],
                            type: 'object'
                        ),
                    ]
                )
            ),
        ]
    )]
    public function me(): JsonResponse
    {
        $result = $this->authService->getCurrentUser();

        if ($result === null) {
            return $this->error('获取用户信息失败', 401);
        }

        return $this->success($result);
    }

    /**
     * 刷新 Token
     */
    #[OA\Post(
        path: '/api/admin/refresh',
        summary: '刷新Token',
        security: [['BearerAuth' => []]],
        tags: ['认证管理'],
        responses: [
            new OA\Response(
                response: 200,
                description: '刷新成功',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'code', type: 'integer', example: 0),
                        new OA\Property(property: 'message', type: 'string', example: '刷新成功'),
                        new OA\Property(
                            property: 'data',
                            properties: [
                                new OA\Property(property: 'token', type: 'string', example: 'eyJ0eXAiOiJKV1QiLCJhbGc...'),
                            ],
                            type: 'object'
                        ),
                    ]
                )
            ),
        ]
    )]
    public function refresh(): JsonResponse
    {
        $token = $this->authService->refreshToken();

        if ($token === null) {
            return $this->error('Token 刷新失败', 401);
        }

        return $this->success(['token' => $token]);
    }
}
