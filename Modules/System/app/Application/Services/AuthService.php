<?php

declare(strict_types=1);

namespace Modules\System\Application\Services;

use Modules\System\Application\DTOs\AdminUserProfile;
use Modules\System\Application\DTOs\CurrentUserResult;
use Modules\System\Application\DTOs\LoginResult;
use Modules\System\Application\Ports\Outbound\TokenServiceInterface;
use Modules\System\Domain\Contracts\PasswordHasherInterface;
use Modules\System\Domain\Repositories\AdminUserRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * 认证应用服务：负责登录、登出、Token 刷新与当前用户信息装配。
 */
readonly class AuthService
{
    public function __construct(
        private AdminUserRepositoryInterface $adminUserRepository,
        private AuthorizationService $authorizationService,
        private TokenServiceInterface $tokenService,
        private PasswordHasherInterface $passwordHasher,
        private LoggerInterface $logger
    ) {}

    /**
     * 登录：校验用户启用状态与密码，签发 JWT 并组装登录结果。校验失败返回 null。
     */
    public function login(string $username, string $password): ?LoginResult
    {
        $user = $this->adminUserRepository->findByUsername($username);

        if ($user === null || ! $user->isEnabled()) {
            return null;
        }

        if (! $user->verifyPassword($password, $this->passwordHasher)) {
            return null;
        }

        $profile = AdminUserProfile::fromEntity($user);
        if ($profile === null) {
            return null;
        }

        $token = $this->tokenService->issueForUserId($profile->id);
        if ($token === null) {
            return null;
        }

        return new LoginResult($token, $profile);
    }

    /** 基于当前请求中的 Token 刷新并返回新 Token；刷新失败返回 null。 */
    public function refreshToken(): ?string
    {
        return $this->tokenService->refresh();
    }

    /** 退出登录：使当前 Token 失效。 */
    public function logout(): void
    {
        $this->tokenService->invalidateCurrent();
    }

    /**
     * 装配当前登录用户信息：校验 Token、加载用户、构建菜单树与按钮权限。
     * 任意环节失败均吞异常并记日志后返回 null，避免拖垮依赖此接口的请求。
     */
    public function getCurrentUser(): ?CurrentUserResult
    {
        try {
            $currentUserId = $this->tokenService->authenticateCurrentUserId();
            if ($currentUserId === null) {
                return null;
            }

            $user = $this->adminUserRepository->findById($currentUserId);
            if ($user === null) {
                return null;
            }

            $profile = AdminUserProfile::fromEntity($user);
            if ($profile === null) {
                return null;
            }

            $menus = $this->authorizationService->getUserMenuTree($profile->id);
            $permissions = $this->authorizationService->getUserButtonPermissions($profile->id);

            return new CurrentUserResult($profile, $menus, $permissions);
        } catch (\Throwable $e) {
            $this->logger->warning('获取当前用户信息失败', [
                'exception' => $e,
            ]);

            return null;
        }
    }
}
