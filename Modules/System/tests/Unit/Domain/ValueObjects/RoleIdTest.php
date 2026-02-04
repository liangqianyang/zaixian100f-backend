<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Domain\ValueObjects;

use Modules\System\Domain\ValueObjects\RoleId;
use PHPUnit\Framework\TestCase;

class RoleIdTest extends TestCase
{
    /**
     * 测试：有效角色ID创建成功
     */
    public function test_can_create_valid_role_id(): void
    {
        $roleId = new RoleId(1);

        $this->assertEquals(1, $roleId->getValue());
        $this->assertEquals('1', (string) $roleId);
    }

    /**
     * 测试：角色ID为0抛出异常
     */
    public function test_role_id_zero_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('角色ID必须大于0');

        new RoleId(0);
    }

    /**
     * 测试：角色ID为负数抛出异常
     */
    public function test_negative_role_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('角色ID必须大于0');

        new RoleId(-1);
    }

    /**
     * 测试：equals 方法比较两个相同角色ID
     */
    public function test_equals_returns_true_for_same_role_id(): void
    {
        $roleId1 = new RoleId(1);
        $roleId2 = new RoleId(1);

        $this->assertTrue($roleId1->equals($roleId2));
    }

    /**
     * 测试：equals 方法比较两个不同角色ID
     */
    public function test_equals_returns_false_for_different_role_id(): void
    {
        $roleId1 = new RoleId(1);
        $roleId2 = new RoleId(2);

        $this->assertFalse($roleId1->equals($roleId2));
    }

    /**
     * 测试：大数值角色ID
     */
    public function test_large_role_id(): void
    {
        $roleId = new RoleId(999999);

        $this->assertEquals(999999, $roleId->getValue());
    }
}
