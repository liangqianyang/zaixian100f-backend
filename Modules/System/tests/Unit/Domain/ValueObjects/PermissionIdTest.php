<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Domain\ValueObjects;

use Modules\System\Domain\ValueObjects\PermissionId;
use PHPUnit\Framework\TestCase;

class PermissionIdTest extends TestCase
{
    /**
     * 测试：有效权限ID创建成功
     */
    public function test_can_create_valid_permission_id(): void
    {
        $permissionId = new PermissionId(1);

        $this->assertEquals(1, $permissionId->getValue());
        $this->assertEquals('1', (string) $permissionId);
    }

    /**
     * 测试：权限ID为0抛出异常
     */
    public function test_permission_id_zero_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('权限ID必须大于0');

        new PermissionId(0);
    }

    /**
     * 测试：权限ID为负数抛出异常
     */
    public function test_negative_permission_id_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('权限ID必须大于0');

        new PermissionId(-1);
    }

    /**
     * 测试：equals 方法比较两个相同权限ID
     */
    public function test_equals_returns_true_for_same_permission_id(): void
    {
        $permissionId1 = new PermissionId(1);
        $permissionId2 = new PermissionId(1);

        $this->assertTrue($permissionId1->equals($permissionId2));
    }

    /**
     * 测试：equals 方法比较两个不同权限ID
     */
    public function test_equals_returns_false_for_different_permission_id(): void
    {
        $permissionId1 = new PermissionId(1);
        $permissionId2 = new PermissionId(2);

        $this->assertFalse($permissionId1->equals($permissionId2));
    }

    /**
     * 测试：大数值权限ID
     */
    public function test_large_permission_id(): void
    {
        $permissionId = new PermissionId(999999);

        $this->assertEquals(999999, $permissionId->getValue());
    }
}
