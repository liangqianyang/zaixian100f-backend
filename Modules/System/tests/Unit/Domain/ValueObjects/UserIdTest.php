<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Domain\ValueObjects;

use Modules\System\Domain\ValueObjects\UserId;
use PHPUnit\Framework\TestCase;

/**
 * 用户ID值对象单元测试
 *
 * 测试 UserId 值对象的核心功能：
 * - 有效ID创建
 * - 无效ID异常（零值、负值）
 * - 值对象相等性比较
 * - 字符串转换
 */
class UserIdTest extends TestCase
{
    /**
     * 测试：创建有效用户ID
     *
     * 验证使用正整数创建用户ID后，
     * 可以正确获取ID值
     */
    public function test_can_create_valid_user_id(): void
    {
        $userId = new UserId(1);
        $this->assertEquals(1, $userId->getValue());
    }

    /**
     * 测试：零值ID抛出异常
     *
     * 验证使用 0 创建用户ID时，
     * 抛出 InvalidArgumentException 异常
     */
    public function test_throws_exception_for_zero_id(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new UserId(0);
    }

    /**
     * 测试：负值ID抛出异常
     *
     * 验证使用负数创建用户ID时，
     * 抛出 InvalidArgumentException 异常
     */
    public function test_throws_exception_for_negative_id(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new UserId(-1);
    }

    /**
     * 测试：相同ID值的相等性比较
     *
     * 验证两个相同ID值的值对象，
     * equals() 方法返回 true
     */
    public function test_equals_returns_true_for_same_value(): void
    {
        $userId1 = new UserId(1);
        $userId2 = new UserId(1);
        $this->assertTrue($userId1->equals($userId2));
    }

    /**
     * 测试：不同ID值的相等性比较
     *
     * 验证两个不同ID值的值对象，
     * equals() 方法返回 false
     */
    public function test_equals_returns_false_for_different_value(): void
    {
        $userId1 = new UserId(1);
        $userId2 = new UserId(2);
        $this->assertFalse($userId1->equals($userId2));
    }

    /**
     * 测试：字符串转换
     *
     * 验证 UserId 转换为字符串时，
     * 返回ID值的字符串表示
     */
    public function test_to_string_returns_string_value(): void
    {
        $userId = new UserId(123);
        $this->assertEquals('123', (string) $userId);
    }
}
