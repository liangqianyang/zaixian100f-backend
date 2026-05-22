<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Domain\ValueObjects;

use Modules\System\Domain\ValueObjects\Status;
use PHPUnit\Framework\TestCase;

/**
 * 状态值对象单元测试
 *
 * 测试 Status 值对象的核心功能：
 * - 启用/禁用状态创建
 * - 状态判断方法
 * - 无效状态值异常
 * - 值对象相等性比较
 */
class StatusTest extends TestCase
{
    /**
     * 测试：创建启用状态
     *
     * 验证使用工厂方法 enabled() 创建启用状态后：
     * - 值为 1
     * - isEnabled() 返回 true
     * - isDisabled() 返回 false
     */
    public function test_can_create_enabled_status(): void
    {
        $status = Status::enabled();
        $this->assertEquals(1, $status->getValue());
        $this->assertTrue($status->isEnabled());
        $this->assertFalse($status->isDisabled());
    }

    /**
     * 测试：创建禁用状态
     *
     * 验证使用工厂方法 disabled() 创建禁用状态后：
     * - 值为 0
     * - isDisabled() 返回 true
     * - isEnabled() 返回 false
     */
    public function test_can_create_disabled_status(): void
    {
        $status = Status::disabled();
        $this->assertEquals(0, $status->getValue());
        $this->assertTrue($status->isDisabled());
        $this->assertFalse($status->isEnabled());
    }

    /**
     * 测试：无效状态值抛出异常
     *
     * 验证使用非 0/1 的值创建状态时，
     * 抛出 InvalidArgumentException 异常
     */
    public function test_throws_exception_for_invalid_value(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Status(2);
    }

    /**
     * 测试：相同状态值的相等性比较
     *
     * 验证两个相同状态值的值对象，
     * equals() 方法返回 true
     */
    public function test_equals_returns_true_for_same_value(): void
    {
        $status1 = Status::enabled();
        $status2 = Status::enabled();
        $this->assertTrue($status1->equals($status2));
    }

    /**
     * 测试：不同状态值的相等性比较
     *
     * 验证两个不同状态值的值对象，
     * equals() 方法返回 false
     */
    public function test_equals_returns_false_for_different_value(): void
    {
        $status1 = Status::enabled();
        $status2 = Status::disabled();
        $this->assertFalse($status1->equals($status2));
    }

    /**
     * 测试：__toString 方法返回状态值字符串
     */
    public function test_to_string_returns_string_value(): void
    {
        $enabled = Status::enabled();
        $disabled = Status::disabled();

        $this->assertEquals('1', (string) $enabled);
        $this->assertEquals('0', (string) $disabled);
    }

    /**
     * 测试：使用常量值直接创建状态
     */
    public function test_can_create_status_with_constants(): void
    {
        $enabled = new Status(Status::ENABLED);
        $disabled = new Status(Status::DISABLED);

        $this->assertTrue($enabled->isEnabled());
        $this->assertTrue($disabled->isDisabled());
    }
}
