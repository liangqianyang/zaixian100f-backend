<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Application\Services;

use Modules\System\Application\Ports\Outbound\PolicyEnforcerInterface;
use Modules\System\Application\Services\AuthorizationService;
use Modules\System\Domain\Entities\Menu;
use Modules\System\Domain\Entities\Permission;
use Modules\System\Domain\Repositories\AdminUserRepositoryInterface;
use Modules\System\Domain\Repositories\MenuRepositoryInterface;
use Modules\System\Domain\Repositories\PermissionRepositoryInterface;
use Modules\System\Domain\Repositories\RoleRepositoryInterface;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\PermissionId;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AuthorizationServiceTest extends TestCase
{
    private AdminUserRepositoryInterface&MockObject $adminUserRepository;

    private RoleRepositoryInterface&MockObject $roleRepository;

    private MenuRepositoryInterface&MockObject $menuRepository;

    private PermissionRepositoryInterface&MockObject $permissionRepository;

    private PolicyEnforcerInterface&MockObject $policyEnforcer;

    private AuthorizationService $service;

    protected function setUp(): void
    {
        $this->adminUserRepository = $this->createMock(AdminUserRepositoryInterface::class);
        $this->roleRepository = $this->createMock(RoleRepositoryInterface::class);
        $this->menuRepository = $this->createMock(MenuRepositoryInterface::class);
        $this->permissionRepository = $this->createMock(PermissionRepositoryInterface::class);
        $this->policyEnforcer = $this->createMock(PolicyEnforcerInterface::class);

        $this->service = new AuthorizationService(
            $this->adminUserRepository,
            $this->roleRepository,
            $this->menuRepository,
            $this->permissionRepository,
            $this->policyEnforcer
        );
    }

    /**
     * 测试：获取用户权限编码
     */
    public function test_get_user_permission_codes(): void
    {
        $this->adminUserRepository->expects($this->once())
            ->method('getRoleIds')
            ->with(1)
            ->willReturn([1, 2]);

        $this->roleRepository->expects($this->once())
            ->method('getPermissionIdsByRoleIds')
            ->with([1, 2])
            ->willReturn([1, 2, 3]);

        $permission1 = new Permission('权限1', 'system:user:list');
        $permission1->setId(new PermissionId(1));
        $permission2 = new Permission('权限2', 'system:user:create');
        $permission2->setId(new PermissionId(2));
        $permission3 = new Permission('权限3', 'system:role:list');
        $permission3->setId(new PermissionId(3));

        $this->permissionRepository->expects($this->once())
            ->method('findByIds')
            ->willReturn([$permission1, $permission2, $permission3]);

        $result = $this->service->getUserPermissionCodes(1);

        $this->assertCount(3, $result);
        $this->assertContains('system:user:list', $result);
        $this->assertContains('system:user:create', $result);
        $this->assertContains('system:role:list', $result);
    }

    /**
     * 测试：用户没有角色时返回空数组
     */
    public function test_get_user_permission_codes_returns_empty_when_no_roles(): void
    {
        $this->adminUserRepository->expects($this->once())
            ->method('getRoleIds')
            ->with(1)
            ->willReturn([]);

        $result = $this->service->getUserPermissionCodes(1);

        $this->assertEmpty($result);
    }

    /**
     * 测试：用户角色没有权限时返回空数组
     */
    public function test_get_user_permission_codes_returns_empty_when_no_permissions(): void
    {
        $this->adminUserRepository->method('getRoleIds')->willReturn([1]);
        $this->roleRepository->method('getPermissionIdsByRoleIds')->willReturn([]);

        $result = $this->service->getUserPermissionCodes(1);

        $this->assertEmpty($result);
    }

    /**
     * 测试：检查用户是否有指定权限 - 有权限
     */
    public function test_has_permission_returns_true(): void
    {
        $permission = new Permission('权限1', 'system:user:list');
        $permission->setId(new PermissionId(1));

        $this->permissionRepository->expects($this->once())
            ->method('findByCode')
            ->with('system:user:list')
            ->willReturn($permission);

        $this->policyEnforcer->expects($this->once())
            ->method('enforcePermission')
            ->with(1, 1)
            ->willReturn(true);

        $result = $this->service->hasPermission(1, 'system:user:list');

        $this->assertTrue($result);
    }

    /**
     * 测试：检查用户是否有指定权限 - 无权限
     */
    public function test_has_permission_returns_false(): void
    {
        $permission = new Permission('权限1', 'system:user:delete');
        $permission->setId(new PermissionId(1));

        $this->permissionRepository->expects($this->once())
            ->method('findByCode')
            ->with('system:user:delete')
            ->willReturn($permission);

        $this->policyEnforcer->expects($this->once())
            ->method('enforcePermission')
            ->with(1, 1)
            ->willReturn(false);

        $result = $this->service->hasPermission(1, 'system:user:delete');

        $this->assertFalse($result);
    }

    /**
     * 测试：检查路径权限 - 未配置权限的路径默认拒绝
     */
    public function test_has_path_permission_returns_false_for_unconfigured_path(): void
    {
        $this->permissionRepository->expects($this->once())
            ->method('findByPathAndMethod')
            ->with('/api/unknown', 'GET')
            ->willReturn(null);

        $result = $this->service->hasPathPermission(1, '/api/unknown', 'GET');

        $this->assertFalse($result);
    }

    /**
     * 测试：检查路径权限 - 有权限
     */
    public function test_has_path_permission_returns_true_when_has_permission(): void
    {
        $permission = new Permission('用户列表', 'system:user:list');
        $permission->setId(new PermissionId(1));

        $this->permissionRepository->method('findByPathAndMethod')
            ->with('/api/users', 'GET')
            ->willReturn($permission);

        $this->policyEnforcer->expects($this->once())
            ->method('enforcePermission')
            ->with(1, 1)
            ->willReturn(true);

        $result = $this->service->hasPathPermission(1, '/api/users', 'GET');

        $this->assertTrue($result);
    }

    /**
     * 测试：获取用户按钮权限编码
     */
    public function test_get_user_button_permissions(): void
    {
        $this->adminUserRepository->method('getRoleIds')->willReturn([1]);
        $this->roleRepository->method('getPermissionIdsByRoleIds')->willReturn([1, 2]);

        $apiPermission = new Permission('用户列表', 'system:user:list');
        $apiPermission->setId(new PermissionId(1));

        $buttonPermission = new Permission('创建用户', 'system:user:create', null, '', Permission::TYPE_BUTTON);
        $buttonPermission->setId(new PermissionId(2));

        $this->permissionRepository->method('findByIds')
            ->willReturn([$apiPermission, $buttonPermission]);

        $this->permissionRepository->method('findEnabledByCodes')
            ->willReturn([$apiPermission, $buttonPermission]);

        $result = $this->service->getUserButtonPermissions(1);

        $this->assertCount(1, $result);
        $this->assertContains('system:user:create', $result);
    }

    /**
     * 测试：获取用户按钮权限编码 - 无角色返回空
     */
    public function test_get_user_button_permissions_returns_empty_when_no_roles(): void
    {
        $this->adminUserRepository->method('getRoleIds')->willReturn([]);

        $result = $this->service->getUserButtonPermissions(1);

        $this->assertEmpty($result);
    }

    /**
     * 测试：获取用户菜单树 - 无权限返回空
     */
    public function test_get_user_menu_tree_returns_empty_when_no_permissions(): void
    {
        $this->adminUserRepository->method('getRoleIds')->willReturn([]);

        $result = $this->service->getUserMenuTree(1);

        $this->assertEmpty($result);
    }

    /**
     * 测试：获取用户菜单树
     */
    public function test_get_user_menu_tree(): void
    {
        $this->adminUserRepository->method('getRoleIds')->willReturn([1]);
        $this->roleRepository->method('getPermissionIdsByRoleIds')->willReturn([1]);

        $permission = new Permission('用户列表', 'system:user:list', new MenuId(2));
        $permission->setId(new PermissionId(1));

        $this->permissionRepository->method('findByIds')->willReturn([$permission]);
        $this->permissionRepository->method('findEnabledByCodes')->willReturn([$permission]);

        $parentMenu = new Menu('system', '系统管理');
        $parentMenu->setId(new MenuId(1));

        $childMenu = new Menu('system_user', '用户管理', new MenuId(1));
        $childMenu->setId(new MenuId(2));

        $this->menuRepository->expects($this->once())
            ->method('findSelfAndAncestorsByIds')
            ->with([2])
            ->willReturn([$parentMenu, $childMenu]);

        $result = $this->service->getUserMenuTree(1);

        $this->assertNotEmpty($result);
    }

    /**
     * 测试：获取用户菜单树时递归排序子菜单
     */
    public function test_get_user_menu_tree_sorts_children_recursively(): void
    {
        $this->adminUserRepository->method('getRoleIds')->willReturn([1]);
        $this->roleRepository->method('getPermissionIdsByRoleIds')->willReturn([1, 2]);

        $slowPermission = new Permission('慢菜单权限', 'system:slow:list', new MenuId(2));
        $slowPermission->setId(new PermissionId(1));
        $fastPermission = new Permission('快菜单权限', 'system:fast:list', new MenuId(3));
        $fastPermission->setId(new PermissionId(2));

        $this->permissionRepository->method('findByIds')->willReturn([$slowPermission, $fastPermission]);
        $this->permissionRepository->method('findEnabledByCodes')->willReturn([$slowPermission, $fastPermission]);

        $parentMenu = new Menu('system', '系统管理');
        $parentMenu->setId(new MenuId(1));

        $slowChild = new Menu('system_slow', '慢菜单', new MenuId(1));
        $slowChild->setId(new MenuId(2));
        $slowChild->setSort(20);

        $fastChild = new Menu('system_fast', '快菜单', new MenuId(1));
        $fastChild->setId(new MenuId(3));
        $fastChild->setSort(10);

        $this->menuRepository->expects($this->once())
            ->method('findSelfAndAncestorsByIds')
            ->with([2, 3])
            ->willReturn([$parentMenu, $slowChild, $fastChild]);

        $result = $this->service->getUserMenuTree(1);

        $children = $result[0]->getChildren();

        $this->assertSame(3, $children[0]->getId()?->getValue());
        $this->assertSame(2, $children[1]->getId()?->getValue());
    }
}
