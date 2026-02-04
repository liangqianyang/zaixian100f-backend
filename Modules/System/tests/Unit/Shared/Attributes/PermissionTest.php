<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Shared\Attributes;

use Modules\System\Shared\Attributes\Permission;
use PHPUnit\Framework\TestCase;

/**
 * 权限注解单元测试
 *
 * 测试 Permission 注解类的核心功能：
 * - 权限注解创建与属性获取
 * - 不同权限类型的创建
 * - 默认值验证
 */
class PermissionTest extends TestCase
{
    /**
     * 测试：创建权限注解
     *
     * 验证使用完整参数创建权限注解后：
     * - code（权限编码）正确设置
     * - name（权限名称）正确设置
     * - menuCode（关联菜单编码）正确设置
     * - type 默认为 2（接口访问权限）
     */
    public function test_can_create_permission_attribute(): void
    {
        $permission = new Permission(
            code: 'system:user:list',
            name: '用户列表',
            menuCode: 'system_user'
        );

        $this->assertEquals('system:user:list', $permission->code);
        $this->assertEquals('用户列表', $permission->name);
        $this->assertEquals('system_user', $permission->menuCode);
        $this->assertEquals(2, $permission->type); // 默认为接口访问
    }

    /**
     * 测试：创建按钮权限
     *
     * 验证可以通过 type 参数指定权限类型：
     * - type=1：菜单权限
     * - type=2：按钮权限
     * - type=3：接口访问权限
     */
    public function test_can_create_button_permission(): void
    {
        $permission = new Permission(
            code: 'system:user:create',
            name: '创建用户',
            menuCode: 'system_user',
            type: 1
        );

        $this->assertEquals(1, $permission->type);
    }
}
