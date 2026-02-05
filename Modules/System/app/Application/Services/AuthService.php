<?php

declare(strict_types=1);

namespace Modules\System\Application\Services;

use Modules\System\Domain\Entities\AdminUser;
use Modules\System\Domain\Entities\Menu;
use Modules\System\Domain\Repositories\AdminUserRepositoryInterface;
use Modules\System\Domain\Services\AuthorizationService;
use Modules\System\Domain\ValueObjects\Password;
use Modules\System\Domain\ValueObjects\Email;
use Modules\System\Domain\ValueObjects\Phone;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\AdminUserModel;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * 认证应用服务
 */
readonly class AuthService
{
    public function __construct(
        private AdminUserRepositoryInterface $adminUserRepository,
        private AuthorizationService         $authorizationService
    ) {
    }

    /**
     * 登录
     *
     * @return array{token: string, user: array<string, mixed>, menus: array<mixed>, permissions: array<string>}|null
     */
    public function login(string $username, string $password): ?array
    {
        $user = $this->adminUserRepository->findByUsername($username);

        if ($user === null || !$user->isEnabled()) {
            return null;
        }

        if (!$user->verifyPassword($password)) {
            return null;
        }

        $userId = $user->getId()?->getValue();
        if ($userId === null) {
            return null;
        }

        // 生成 JWT Token
        $model = AdminUserModel::find($userId);
        $token = JWTAuth::fromUser($model);

        return [
            'token' => $token,
            'user' => [
                'id' => $userId,
                'username' => $user->getUsername(),
                'realname' => $user->getRealname(),
                'email' => $user->getEmail()->getValue(),
                'phone' => $user->getPhone()->getValue(),
                'avatar' => $user->getAvatar(),
            ],
        ];
    }

    /**
     * 刷新 Token
     */
    public function refreshToken(): ?string
    {
        try {
            return JWTAuth::refresh();
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * 退出登录
     */
    public function logout(): void
    {
        JWTAuth::invalidate(JWTAuth::getToken());
    }

    /**
     * 获取当前用户信息
     *
     * @return array<string, mixed>|null
     */
    public function getCurrentUser(): ?array
    {
        try {
            $model = JWTAuth::parseToken()->authenticate();
            if (!$model) {
                return null;
            }

            $user = $this->adminUserRepository->findById($model->id);
            if ($user === null) {
                return null;
            }

            $userId = $user->getId()?->getValue();
            $menus = $this->authorizationService->getUserMenuTree($userId);
            $permissions = $this->authorizationService->getUserButtonPermissions($userId);

            return [
                'user' => [
                    'id' => $userId,
                    'username' => $user->getUsername(),
                    'realname' => $user->getRealname(),
                    'email' => $user->getEmail()->getValue(),
                    'phone' => $user->getPhone()->getValue(),
                    'avatar' => $user->getAvatar(),
                ],
                'menus' => $this->formatMenuTree($menus),
                'permissions' => $permissions,
            ];
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * 格式化菜单树
     *
     * @param Menu[] $menus
     * @return array<array<string, mixed>>
     */
    private function formatMenuTree(array $menus): array
    {
        $result = [];
        foreach ($menus as $menu) {
            $item = [
                'id' => $menu->getId()?->getValue(),
                'code' => $menu->getCode(),
                'name' => $menu->getName(),
                'type' => $menu->getType(),
                // 路由相关
                'route_name' => $menu->getRouteName(),
                'path' => $menu->getPath(),
                'component' => $menu->getComponent(),
                'redirect' => $menu->getRedirect(),
                // 图标
                'icon' => $menu->getIcon(),
                'right_icon' => $menu->getRightIcon(),
                // 动画
                'enter_transition' => $menu->getEnterTransition(),
                'leave_transition' => $menu->getLeaveTransition(),
                // 菜单激活
                'active_menu' => $menu->getActiveMenu(),
                // 显示控制
                'is_show' => $menu->getIsShow(),
                'show_parent' => $menu->getShowParent(),
                'is_cache' => $menu->getIsCache(),
                'is_tab' => $menu->getIsTab(),
                'is_affix' => $menu->getIsAffix(),
                // iframe
                'iframe_url' => $menu->getIframeUrl(),
                'iframe_loading' => $menu->getIframeLoading(),
                // 排序
                'sort' => $menu->getSort(),
                // 子菜单
                'children' => $this->formatMenuTree($menu->getChildren()),
            ];
            $result[] = $item;
        }
        return $result;
    }
}
