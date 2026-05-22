<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Domain\Entities;

use DateTimeImmutable;
use Modules\System\Domain\Entities\Permission;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\PermissionId;
use Modules\System\Domain\ValueObjects\Status;
use PHPUnit\Framework\TestCase;

class PermissionTest extends TestCase
{
    /**
     * 测试：创建权限成功
     */
    public function test_can_create_permission(): void
    {
        $permission = new Permission('用户列表', 'system:user:list');

        $this->assertEquals('用户列表', $permission->getName());
        $this->assertEquals('system:user:list', $permission->getCode());
        $this->assertTrue($permission->isEnabled());
    }

    /**
     * 测试：设置和获取ID
     */
    public function test_can_set_and_get_id(): void
    {
        $permission = new Permission('用户列表', 'system:user:list');
        $this->assertNull($permission->getId());

        $permission->setId(new PermissionId(1));
        $this->assertEquals(1, $permission->getId()->getValue());
    }

    public function test_name_and_code_cannot_be_blank(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Permission(' ', 'system:user:list');
    }

    public function test_permission_id_can_only_be_set_once(): void
    {
        $permission = new Permission('用户列表', 'system:user:list');
        $permission->setId(new PermissionId(1));

        $this->expectException(\LogicException::class);

        $permission->setId(new PermissionId(2));
    }

    /**
     * 测试：默认类型为 API
     */
    public function test_default_type_is_api(): void
    {
        $permission = new Permission('用户列表', 'system:user:list');

        $this->assertEquals(Permission::TYPE_API, $permission->getType());
        $this->assertTrue($permission->isApiType());
        $this->assertFalse($permission->isButtonType());
    }

    /**
     * 测试：创建按钮类型权限
     */
    public function test_can_create_button_type_permission(): void
    {
        $permission = new Permission(
            '创建用户',
            'system:user:create',
            null,
            '',
            Permission::TYPE_BUTTON
        );

        $this->assertEquals(Permission::TYPE_BUTTON, $permission->getType());
        $this->assertTrue($permission->isButtonType());
        $this->assertFalse($permission->isApiType());
    }

    /**
     * 测试：设置菜单ID
     */
    public function test_can_set_menu_id(): void
    {
        $permission = new Permission('用户列表', 'system:user:list');
        $this->assertEquals(0, $permission->getMenuId()->getValue());

        $menuId = new MenuId(1);
        $permission->setMenuId($menuId);
        $this->assertEquals(1, $permission->getMenuId()->getValue());
    }

    /**
     * 测试：启用和禁用权限
     */
    public function test_can_enable_and_disable_permission(): void
    {
        $permission = new Permission('用户列表', 'system:user:list');
        $this->assertTrue($permission->isEnabled());

        $permission->disable();
        $this->assertFalse($permission->isEnabled());

        $permission->enable();
        $this->assertTrue($permission->isEnabled());
    }

    /**
     * 测试：设置名称
     */
    public function test_can_set_name(): void
    {
        $permission = new Permission('用户列表', 'system:user:list');
        $permission->setName('管理员列表');

        $this->assertEquals('管理员列表', $permission->getName());
    }

    /**
     * 测试：设置编码
     */
    public function test_can_set_code(): void
    {
        $permission = new Permission('用户列表', 'system:user:list');
        $permission->setCode('system:admin:list');

        $this->assertEquals('system:admin:list', $permission->getCode());
    }

    /**
     * 测试：设置描述
     */
    public function test_can_set_description(): void
    {
        $permission = new Permission('用户列表', 'system:user:list');
        $permission->setDescription('查看用户列表的权限');

        $this->assertEquals('查看用户列表的权限', $permission->getDescription());
    }

    /**
     * 测试：设置路径和方法
     */
    public function test_can_set_path_and_method(): void
    {
        $permission = new Permission('用户列表', 'system:user:list');

        $permission->setPath('/api/admin/users');
        $permission->setMethod('GET');

        $this->assertEquals('/api/admin/users', $permission->getPath());
        $this->assertEquals('GET', $permission->getMethod());
    }

    /**
     * 测试：设置排序
     */
    public function test_can_set_sort(): void
    {
        $permission = new Permission('用户列表', 'system:user:list');
        $this->assertEquals(0, $permission->getSort());

        $permission->setSort(10);
        $this->assertEquals(10, $permission->getSort());
    }

    /**
     * 测试：设置类型
     */
    public function test_can_set_type(): void
    {
        $permission = new Permission('用户列表', 'system:user:list');

        $permission->setType(Permission::TYPE_BUTTON);

        $this->assertEquals(Permission::TYPE_BUTTON, $permission->getType());
        $this->assertTrue($permission->isButtonType());
    }

    /**
     * 测试：设置时间戳
     */
    public function test_can_set_timestamps(): void
    {
        $permission = new Permission('用户列表', 'system:user:list');
        $now = new DateTimeImmutable;

        $permission->setCreatedAt($now);
        $permission->setUpdatedAt($now);

        $this->assertEquals($now, $permission->getCreatedAt());
        $this->assertEquals($now, $permission->getUpdatedAt());
    }

    /**
     * 测试：获取状态值对象
     */
    public function test_can_get_status(): void
    {
        $permission = new Permission('用户列表', 'system:user:list');

        $this->assertInstanceOf(Status::class, $permission->getStatus());
    }

    /**
     * 测试：创建带所有参数的权限
     */
    public function test_can_create_permission_with_all_params(): void
    {
        $menuId = new MenuId(1);
        $status = Status::disabled();

        $permission = new Permission(
            '用户列表',
            'system:user:list',
            $menuId,
            '查看用户列表',
            Permission::TYPE_API,
            '/api/admin/users',
            'GET',
            10,
            $status
        );

        $this->assertEquals('用户列表', $permission->getName());
        $this->assertEquals('system:user:list', $permission->getCode());
        $this->assertEquals(1, $permission->getMenuId()->getValue());
        $this->assertEquals('查看用户列表', $permission->getDescription());
        $this->assertEquals(Permission::TYPE_API, $permission->getType());
        $this->assertEquals('/api/admin/users', $permission->getPath());
        $this->assertEquals('GET', $permission->getMethod());
        $this->assertEquals(10, $permission->getSort());
        $this->assertFalse($permission->isEnabled());
    }
}
