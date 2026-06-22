<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\System\Application\Services\AuthService;
use Modules\System\Interfaces\Requests\LoginRequest;
use Modules\System\Interfaces\Resources\Admin\MenuResource;
use Shared\Application\Commands\RecordBehaviorLogCommand;
use Shared\Application\Services\BehaviorLogService;
use Shared\Domain\BehaviorLogs\BehaviorType;
use Shared\Domain\Exceptions\ErrorCode\AuthErrorCode;
use Shared\Interfaces\Controllers\AdminBaseController;

/**
 * 认证控制器
 */
class AuthController extends AdminBaseController
{
    /** 注入认证应用服务与行为日志服务（登录需异步记录）。 */
    public function __construct(
        private readonly AuthService $authService,
        private readonly BehaviorLogService $behaviorLogService
    ) {}

    /**
     * 用户登录
     *
     * @unauthenticated
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login(
            $request->input('username'),
            $request->input('password')
        );

        if ($result === null) {
            return $this->error(AuthErrorCode::INVALID_CREDENTIALS, httpStatus: 401);
        }

        $user = $result->user;
        $operatorName = $user->displayName();
        $this->behaviorLogService->recordQuietly(new RecordBehaviorLogCommand(
            actionName: BehaviorType::BACKEND_LOGIN->value,
            actionLabel: BehaviorType::BACKEND_LOGIN->label(),
            userId: $user->id,
            userName: $operatorName,
            path: '/api/admin/login',
            method: $request->method(),
            statusCode: 200,
            requestId: $request->headers->get('X-Request-Id') ?? $request->headers->get('X-Correlation-Id') ?? '',
            data: [
                'username' => $user->username,
            ],
            ip: $request->ip(),
            userAgent: (string) $request->userAgent()
        ));

        return $this->success($result->toArray(), '登录成功');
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
    public function me(Request $request): JsonResponse
    {
        $result = $this->authService->getCurrentUser();

        if ($result === null) {
            return $this->error(AuthErrorCode::TOKEN_INVALID, '获取用户信息失败', httpStatus: 401);
        }

        return $this->success([
            'user' => $result->user->toArray(),
            'menus' => MenuResource::collectionToTreeArray($result->menus, $request),
            'permissions' => $result->permissions,
        ]);
    }

    /**
     * 刷新 Token
     */
    public function refresh(): JsonResponse
    {
        $token = $this->authService->refreshToken();

        if ($token === null) {
            return $this->error(AuthErrorCode::TOKEN_REFRESH_FAILED, httpStatus: 401);
        }

        return $this->success(['token' => $token]);
    }
}
