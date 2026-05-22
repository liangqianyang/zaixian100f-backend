<?php

declare(strict_types=1);

namespace Tests\Unit\Shared\Interfaces\Attributes;

use PHPUnit\Framework\TestCase;
use Shared\Interfaces\Attributes\Permission;

/**
 * 权限注解单元测试
 *
 * 测试 Permission 注解类的核心功能：
 * - 权限注解创建与属性获取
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
    }
}
