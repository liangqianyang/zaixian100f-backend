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
 * 授权应用服务：聚合用户、角色、权限、菜单仓储，提供权限判定与菜单树构建。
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
     * 按角色聚合用户拥有的全部权限编码（角色 → 权限 id → 权限实体 → code）。
     *
     * @return string[]
     */
    public function getUserPermissionCodes(int $userId): array
    {
        $roleIds = $this->adminUserRepository->getRoleIds($userId);
        if (empty($roleIds)) {
            return [];
        }

        $permissionIds = $this->roleRepository->getPermissionIdsByRoleIds($roleIds);
        if (empty($permissionIds)) {
            return [];
        }

        $permissions = $this->permissionRepository->findByIds($permissionIds);

        return array_map(fn (Permission $p) => $p->getCode(), $permissions);
    }

    /** 按权限编码检查用户是否拥有指定权限。 */
    public function hasPermission(int $userId, string $permissionCode): bool
    {
        $permission = $this->permissionRepository->findByCode($permissionCode);
        if ($permission === null) {
            return false;
        }

        return $this->enforcePermission($userId, $permission);
    }

    /** 按请求路径与方法检查用户是否拥有对应的 API 访问权限。 */
    public function hasPathPermission(int $userId, string $path, string $method): bool
    {
        $permission = $this->permissionRepository->findByPathAndMethod($path, $method);
        if ($permission === null) {
            return false;
        }

        return $this->enforcePermission($userId, $permission);
    }

    /**
     * 委托策略执行器（Casbin）判定用户对某权限的最终授权。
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
     * 构建用户可访问的菜单树：仅收集已拥有权限命中的菜单及其全部父级。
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

        // CTE 已返回目标菜单及所有父级，直接构建树
        $menus = $this->menuRepository->findSelfAndAncestorsByIds($menuIds);

        return $this->buildMenuTree($menus);
    }

    /**
     * 收集用户拥有的按钮类型权限编码（供前端按钮级控制）。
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
     * 从扁平菜单集合构建父子树：先建 id 索引，再把子节点挂到父节点下。
     *
     * @param  Menu[]  $menus  已包含目标菜单和所有父级的完整集合
     * @return Menu[]
     */
    private function buildMenuTree(array $menus): array
    {
        $menuMap = [];
        foreach ($menus as $menu) {
            $id = $menu->getId()?->getValue();
            if ($id !== null) {
                $menuMap[$id] = $menu;
            }
        }

        $tree = [];
        foreach ($menuMap as $menu) {
            $parentId = $menu->getParentId()->getValue();
            if ($parentId === 0) {
                $tree[] = $menu;
            } elseif (isset($menuMap[$parentId])) {
                $menuMap[$parentId]->addChild($menu);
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

    /** 菜单排序比较：先按 sort 升序，相同则按 id 兜底保证稳定排序。 */
    private function compareMenuSort(Menu $a, Menu $b): int
    {
        return $a->getSort() <=> $b->getSort()
            ?: ($a->getId()?->getValue() ?? 0) <=> ($b->getId()?->getValue() ?? 0);
    }
}
