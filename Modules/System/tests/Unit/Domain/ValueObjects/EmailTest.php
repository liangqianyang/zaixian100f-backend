<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Domain\ValueObjects;

use Modules\System\Domain\ValueObjects\Email;
use PHPUnit\Framework\TestCase;

/**
 * 邮箱值对象单元测试
 *
 * 测试 Email 值对象的核心功能：
 * - 有效邮箱创建
 * - 空邮箱处理
 * - 无效邮箱异常
 * - 值对象相等性比较
 */
class EmailTest extends TestCase
{
    /**
     * 测试：创建有效邮箱
     *
     * 验证使用有效邮箱地址创建值对象后，
     * 可以正确获取邮箱值
     */
    public function test_can_create_valid_email(): void
    {
        $email = new Email('test@example.com');
        $this->assertEquals('test@example.com', $email->getValue());
    }

    /**
     * 测试：创建空邮箱
     *
     * 验证邮箱字段允许为空，
     * 空邮箱 isEmpty() 返回 true
     */
    public function test_can_create_empty_email(): void
    {
        $email = new Email('');
        $this->assertTrue($email->isEmpty());
    }

    /**
     * 测试：无效邮箱格式抛出异常
     *
     * 验证使用无效邮箱格式创建时，
     * 抛出 InvalidArgumentException 异常
     */
    public function test_throws_exception_for_invalid_email(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Email('invalid-email');
    }

    /**
     * 测试：值对象相等性比较
     *
     * 验证两个相同邮箱值的值对象，
     * equals() 方法返回 true
     */
    public function test_equals_returns_true_for_same_value(): void
    {
        $email1 = new Email('test@example.com');
        $email2 = new Email('test@example.com');
        $this->assertTrue($email1->equals($email2));
    }

    /**
     * 测试：不同邮箱值对象比较返回 false
     */
    public function test_equals_returns_false_for_different_value(): void
    {
        $email1 = new Email('test@example.com');
        $email2 = new Email('other@example.com');
        $this->assertFalse($email1->equals($email2));
    }

    /**
     * 测试：__toString 方法返回邮箱值
     */
    public function test_to_string_returns_email_value(): void
    {
        $email = new Email('test@example.com');
        $this->assertEquals('test@example.com', (string) $email);
    }

    /**
     * 测试：isEmpty 对非空邮箱返回 false
     */
    public function test_is_empty_returns_false_for_non_empty_email(): void
    {
        $email = new Email('test@example.com');
        $this->assertFalse($email->isEmpty());
    }
}
