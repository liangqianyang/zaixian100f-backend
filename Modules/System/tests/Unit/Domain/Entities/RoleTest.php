<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Domain\Entities;

use Modules\System\Domain\Entities\Role;
use Modules\System\Domain\ValueObjects\RoleId;
use PHPUnit\Framework\TestCase;

/**
 * 角色实体单元测试
 *
 * 测试 Role 实体的核心功能：
 * - 角色创建与基本属性
 * - 角色状态启用/禁用
 * - 权限关联
 */
class RoleTest extends TestCase
{
    /**
     * 测试：创建角色
     *
     * 验证使用名称和描述创建角色后：
     * - 名称正确设置
     * - 描述正确设置
     * - 默认状态为启用
     */
    public function test_can_create_role(): void
    {
        $role = new Role('管理员', '系统管理员角色');

        $this->assertEquals('管理员', $role->getName());
        $this->assertEquals('系统管理员角色', $role->getDescription());
        $this->assertTrue($role->isEnabled());
    }

    /**
     * 测试：设置角色ID
     *
     * 验证可以通过 RoleId 值对象设置角色ID，
     * 并正确获取ID值
     */
    public function test_can_set_role_id(): void
    {
        $role = new Role('管理员');
        $role->setId(new RoleId(1));

        $this->assertEquals(1, $role->getId()->getValue());
    }

    public function test_name_cannot_be_blank(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Role(' ');
    }

    public function test_role_id_can_only_be_set_once(): void
    {
        $role = new Role('管理员');
        $role->setId(new RoleId(1));

        $this->expectException(\LogicException::class);

        $role->setId(new RoleId(2));
    }

    /**
     * 测试：设置角色权限
     *
     * 验证可以为角色设置多个权限ID，
     * 并正确获取权限ID列表
     */
    public function test_can_set_permission_ids(): void
    {
        $role = new Role('管理员');
        $role->setPermissionIds([1, 2, 3]);

        $this->assertEquals([1, 2, 3], $role->getPermissionIds());
    }

    /**
     * 测试：启用和禁用角色
     *
     * 验证角色状态切换功能：
     * - 新建角色默认启用
     * - 调用 disable() 后变为禁用
     * - 调用 enable() 后恢复启用
     */
    public function test_can_enable_and_disable_role(): void
    {
        $role = new Role('管理员');

        $this->assertTrue($role->isEnabled());

        $role->disable();
        $this->assertFalse($role->isEnabled());

        $role->enable();
        $this->assertTrue($role->isEnabled());
    }
}
