<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Domain\ValueObjects;

use Modules\System\Domain\ValueObjects\Phone;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    /**
     * 测试：有效手机号创建成功
     */
    public function test_can_create_valid_phone(): void
    {
        $phone = new Phone('13800138000');

        $this->assertEquals('13800138000', $phone->getValue());
        $this->assertEquals('13800138000', (string) $phone);
    }

    /**
     * 测试：空手机号创建成功
     */
    public function test_can_create_empty_phone(): void
    {
        $phone = new Phone('');

        $this->assertEquals('', $phone->getValue());
        $this->assertTrue($phone->isEmpty());
    }

    /**
     * 测试：无效手机号格式抛出异常
     */
    public function test_invalid_phone_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('手机号格式不正确');

        new Phone('12345678901');
    }

    /**
     * 测试：手机号长度不正确抛出异常
     */
    public function test_phone_with_wrong_length_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('手机号格式不正确');

        new Phone('1380013800');
    }

    /**
     * 测试：equals 方法比较两个相同手机号
     */
    public function test_equals_returns_true_for_same_phone(): void
    {
        $phone1 = new Phone('13800138000');
        $phone2 = new Phone('13800138000');

        $this->assertTrue($phone1->equals($phone2));
    }

    /**
     * 测试：equals 方法比较两个不同手机号
     */
    public function test_equals_returns_false_for_different_phone(): void
    {
        $phone1 = new Phone('13800138000');
        $phone2 = new Phone('13900139000');

        $this->assertFalse($phone1->equals($phone2));
    }

    /**
     * 测试：isEmpty 方法对非空手机号返回 false
     */
    public function test_isEmpty_returns_false_for_non_empty_phone(): void
    {
        $phone = new Phone('13800138000');

        $this->assertFalse($phone->isEmpty());
    }

    /**
     * 测试：各种有效手机号前缀
     */
    public function test_valid_phone_prefixes(): void
    {
        $validPrefixes = ['13', '14', '15', '16', '17', '18', '19'];

        foreach ($validPrefixes as $prefix) {
            $phone = new Phone($prefix . '800138000');
            $this->assertFalse($phone->isEmpty());
        }
    }
}
