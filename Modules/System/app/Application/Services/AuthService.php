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
 * 认证应用服务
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
     * 登录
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

    /**
     * 刷新 Token
     */
    public function refreshToken(): ?string
    {
        return $this->tokenService->refresh();
    }

    /**
     * 退出登录
     */
    public function logout(): void
    {
        $this->tokenService->invalidateCurrent();
    }

    /**
     * 获取当前用户信息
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
