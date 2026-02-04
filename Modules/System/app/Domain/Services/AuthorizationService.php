<?php

declare(strict_types=1);

namespace Modules\System\Domain\Services;

use Modules\System\Domain\Entities\AdminUser;
use Modules\System\Domain\Entities\Menu;
use Modules\System\Domain\Entities\Permission;
use Modules\System\Domain\Repositories\AdminUserRepositoryInterface;
use Modules\System\Domain\Repositories\RoleRepositoryInterface;
use Modules\System\Domain\Repositories\MenuRepositoryInterface;
use Modules\System\Domain\Repositories\PermissionRepositoryInterface;

/**
 * 授权领域服务
 */
class AuthorizationService
{
    public function __construct(
        private AdminUserRepositoryInterface $adminUserRepository,
        private RoleRepositoryInterface $roleRepository,
        private MenuRepositoryInterface $menuRepository,
        private PermissionRepositoryInterface $permissionRepository
    ) {
    }

    /**
     * 获取用户的所有权限编码
     *
     * @return string[]
     */
    public function getUserPermissionCodes(int $userId): array
    {
        $roleIds = $this->adminUserRepository->getRoleIds($userId);
        if (empty($roleIds)) {
            return [];
        }

        $permissionIds = [];
        foreach ($roleIds as $roleId) {
            $permissionIds = array_merge($permissionIds, $this->roleRepository->getPermissionIds($roleId));
        }

        $permissionIds = array_unique($permissionIds);
        if (empty($permissionIds)) {
            return [];
        }

        $permissions = $this->permissionRepository->findByIds($permissionIds);

        return array_map(fn(Permission $p) => $p->getCode(), $permissions);
    }

    /**
     * 检查用户是否有指定权限
     */
    public function hasPermission(int $userId, string $permissionCode): bool
    {
        $permissionCodes = $this->getUserPermissionCodes($userId);
        return in_array($permissionCode, $permissionCodes, true);
    }

    /**
     * 检查用户是否有指定路径的访问权限
     */
    public function hasPathPermission(int $userId, string $path, string $method): bool
    {
        $permission = $this->permissionRepository->findByPathAndMethod($path, $method);
        if ($permission === null) {
            return true; // 未配置权限的路径默认放行
        }

        return $this->hasPermission($userId, $permission->getCode());
    }

    /**
     * 获取用户可访问的菜单树
     *
     * @return Menu[]
     */
    public function getUserMenuTree(int $userId): array
    {
        $permissionCodes = $this->getUserPermissionCodes($userId);
        if (empty($permissionCodes)) {
            return [];
        }

        // 获取权限关联的菜单ID
        $permissions = $this->permissionRepository->findAllEnabled();
        $menuIds = [];

        foreach ($permissions as $permission) {
            if (in_array($permission->getCode(), $permissionCodes, true)) {
                $menuId = $permission->getMenuId()->getValue();
                if ($menuId > 0) {
                    $menuIds[] = $menuId;
                }
            }
        }

        $menuIds = array_unique($menuIds);
        if (empty($menuIds)) {
            return [];
        }

        // 获取菜单并补充父级菜单
        $menus = $this->menuRepository->findByIds($menuIds);
        $allMenus = $this->menuRepository->findAllEnabled();

        // 构建完整菜单树（包含父级）
        return $this->buildMenuTree($menus, $allMenus);
    }

    /**
     * 获取用户按钮权限编码列表
     *
     * @return string[]
     */
    public function getUserButtonPermissions(int $userId): array
    {
        $permissionCodes = $this->getUserPermissionCodes($userId);
        if (empty($permissionCodes)) {
            return [];
        }

        $permissions = $this->permissionRepository->findAllEnabled();
        $buttonCodes = [];

        foreach ($permissions as $permission) {
            if ($permission->isButtonType() && in_array($permission->getCode(), $permissionCodes, true)) {
                $buttonCodes[] = $permission->getCode();
            }
        }

        return $buttonCodes;
    }

    /**
     * 构建菜单树
     *
     * @param Menu[] $targetMenus 目标菜单（用户有权限的菜单）
     * @param Menu[] $allMenus 所有菜单
     * @return Menu[]
     */
    private function buildMenuTree(array $targetMenus, array $allMenus): array
    {
        // 获取所有需要展示的菜单ID（包括父级）
        $targetIds = array_map(fn(Menu $m) => $m->getId()?->getValue(), $targetMenus);
        $needIds = $this->collectParentIds($targetIds, $allMenus);
        $needIds = array_unique(array_merge($targetIds, $needIds));

        // 过滤出需要的菜单
        $menuMap = [];
        foreach ($allMenus as $menu) {
            $id = $menu->getId()?->getValue();
            if ($id !== null && in_array($id, $needIds, true)) {
                $menuMap[$id] = $menu;
            }
        }

        // 构建树结构
        $tree = [];
        foreach ($menuMap as $menu) {
            $parentId = $menu->getParentId()->getValue();
            if ($parentId === 0) {
                $tree[] = $menu;
            } else {
                if (isset($menuMap[$parentId])) {
                    $menuMap[$parentId]->addChild($menu);
                }
            }
        }

        // 按排序字段排序
        usort($tree, fn(Menu $a, Menu $b) => $a->getSort() <=> $b->getSort());

        return $tree;
    }

    /**
     * 递归收集父级菜单ID
     *
     * @param array<int|null> $menuIds
     * @param Menu[] $allMenus
     * @return array<int>
     */
    private function collectParentIds(array $menuIds, array $allMenus): array
    {
        $menuMap = [];
        foreach ($allMenus as $menu) {
            $id = $menu->getId()?->getValue();
            if ($id !== null) {
                $menuMap[$id] = $menu;
            }
        }

        $parentIds = [];
        foreach ($menuIds as $menuId) {
            if ($menuId === null || !isset($menuMap[$menuId])) {
                continue;
            }

            $currentMenu = $menuMap[$menuId];
            while (true) {
                $parentId = $currentMenu->getParentId()->getValue();
                if ($parentId === 0 || !isset($menuMap[$parentId])) {
                    break;
                }
                $parentIds[] = $parentId;
                $currentMenu = $menuMap[$parentId];
            }
        }

        return $parentIds;
    }
}
