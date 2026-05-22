<?php

declare(strict_types=1);

namespace Modules\System\Application\Services;

use Modules\System\Application\Ports\Outbound\PolicyEnforcerInterface;
use Modules\System\Domain\Entities\Menu;
use Modules\System\Domain\Entities\Permission;
use Modules\System\Domain\Repositories\AdminUserRepositoryInterface;
use Modules\System\Domain\Repositories\MenuRepositoryInterface;
use Modules\System\Domain\Repositories\PermissionRepositoryInterface;
use Modules\System\Domain\Repositories\RoleRepositoryInterface;

/**
 * 授权应用服务
 */
readonly class AuthorizationService
{
    public function __construct(
        private AdminUserRepositoryInterface $adminUserRepository,
        private RoleRepositoryInterface $roleRepository,
        private MenuRepositoryInterface $menuRepository,
        private PermissionRepositoryInterface $permissionRepository,
        private PolicyEnforcerInterface $policyEnforcer
    ) {}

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

        return array_map(fn (Permission $p) => $p->getCode(), $permissions);
    }

    /**
     * 检查用户是否有指定权限
     */
    public function hasPermission(int $userId, string $permissionCode): bool
    {
        $permission = $this->permissionRepository->findByCode($permissionCode);
        if ($permission === null) {
            return false;
        }

        return $this->enforcePermission($userId, $permission);
    }

    /**
     * 检查用户是否有指定路径的访问权限
     */
    public function hasPathPermission(int $userId, string $path, string $method): bool
    {
        $permission = $this->permissionRepository->findByPathAndMethod($path, $method);
        if ($permission === null) {
            return false;
        }

        return $this->enforcePermission($userId, $permission);
    }

    /**
     * 通过策略执行器检查用户是否拥有权限实体对应的策略
     */
    private function enforcePermission(int $userId, Permission $permission): bool
    {
        $permissionId = $permission->getId();
        if ($permissionId === null) {
            return false;
        }

        return $this->policyEnforcer->enforcePermission($userId, $permissionId->getValue());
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

        // 只加载当前用户已拥有的启用权限，避免全量权限表内存过滤。
        $permissions = $this->permissionRepository->findEnabledByCodes($permissionCodes);
        $menuIds = [];

        foreach ($permissions as $permission) {
            $menuId = $permission->getMenuId()->getValue();
            if ($menuId > 0) {
                $menuIds[] = $menuId;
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

        $permissions = $this->permissionRepository->findEnabledByCodes($permissionCodes);
        $buttonCodes = [];

        foreach ($permissions as $permission) {
            if ($permission->isButtonType()) {
                $buttonCodes[] = $permission->getCode();
            }
        }

        return $buttonCodes;
    }

    /**
     * 构建菜单树
     *
     * @param  Menu[]  $targetMenus  目标菜单（用户有权限的菜单）
     * @param  Menu[]  $allMenus  所有菜单
     * @return Menu[]
     */
    private function buildMenuTree(array $targetMenus, array $allMenus): array
    {
        // 获取所有需要展示的菜单ID（包括父级）
        $targetIds = array_map(fn (Menu $m) => $m->getId()?->getValue(), $targetMenus);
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

        return $this->sortMenuTree($tree);
    }

    /**
     * 递归排序菜单树
     *
     * @param  Menu[]  $menus
     * @return Menu[]
     */
    private function sortMenuTree(array $menus): array
    {
        usort($menus, fn (Menu $a, Menu $b): int => $this->compareMenuSort($a, $b));

        foreach ($menus as $menu) {
            $children = $menu->getChildren();
            if ($children !== []) {
                $menu->setChildren($this->sortMenuTree($children));
            }
        }

        return $menus;
    }

    private function compareMenuSort(Menu $a, Menu $b): int
    {
        return $a->getSort() <=> $b->getSort()
            ?: ($a->getId()?->getValue() ?? 0) <=> ($b->getId()?->getValue() ?? 0);
    }

    /**
     * 递归收集父级菜单ID
     *
     * @param  array<int|null>  $menuIds
     * @param  Menu[]  $allMenus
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
            if ($menuId === null || ! isset($menuMap[$menuId])) {
                continue;
            }

            $currentMenu = $menuMap[$menuId];
            while (true) {
                $parentId = $currentMenu->getParentId()->getValue();
                if ($parentId === 0 || ! isset($menuMap[$parentId])) {
                    break;
                }
                $parentIds[] = $parentId;
                $currentMenu = $menuMap[$parentId];
            }
        }

        return $parentIds;
    }
}
