<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Controllers;

use Modules\System\Application\Services\AuthService;
use Modules\System\Interfaces\Requests\LoginRequest;
use Illuminate\Http\JsonResponse;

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
    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login(
            $request->input('username'),
            $request->input('password')
        );

        if ($result === null) {
            return $this->error('用户名或密码错误', httpStatus: 401);
        }

        return $this->success($result, '登录成功');
    }

    /**
     * 退出登录
     */
    public function logout(): JsonResponse
    {
        $this->authService->logout();
        return $this->success(null, '退出成功');
    }

    /**
     * 获取当前用户信息
     */
    public function me(): JsonResponse
    {
        $result = $this->authService->getCurrentUser();

        if ($result === null) {
            return $this->error('获取用户信息失败', httpStatus: 401);
        }

        return $this->success($result);
    }

    /**
     * 刷新 Token
     */
    public function refresh(): JsonResponse
    {
        $token = $this->authService->refreshToken();

        if ($token === null) {
            return $this->error('Token 刷新失败', httpStatus: 401);
        }

        return $this->success(['token' => $token]);
    }
}
