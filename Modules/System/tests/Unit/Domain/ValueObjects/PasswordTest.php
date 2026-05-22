<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Domain\ValueObjects;

use Modules\System\Domain\ValueObjects\Password;
use Modules\System\Tests\Support\FakePasswordHasher;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    private FakePasswordHasher $passwordHasher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->passwordHasher = new FakePasswordHasher;
    }

    /**
     * 测试：从明文密码创建成功
     */
    public function test_can_create_password_from_plain_text(): void
    {
        $password = Password::fromPlainText('password123', $this->passwordHasher);

        $this->assertNotEmpty($password->getValue());
        $this->assertNotEquals('password123', $password->getValue());
    }

    /**
     * 测试：密码长度少于6位抛出异常
     */
    public function test_password_less_than_6_chars_throws_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('密码长度不能少于6位');

        Password::fromPlainText('12345', $this->passwordHasher);
    }

    /**
     * 测试：6位密码创建成功
     */
    public function test_password_with_6_chars_succeeds(): void
    {
        $password = Password::fromPlainText('123456', $this->passwordHasher);

        $this->assertNotEmpty($password->getValue());
    }

    /**
     * 测试：从哈希值创建密码
     */
    public function test_can_create_password_from_hash(): void
    {
        $hashedValue = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        $password = Password::fromHash($hashedValue);

        $this->assertEquals($hashedValue, $password->getValue());
    }

    /**
     * 测试：验证正确密码返回 true
     */
    public function test_verify_correct_password_returns_true(): void
    {
        $password = Password::fromPlainText('password123', $this->passwordHasher);

        $this->assertTrue($password->verify('password123', $this->passwordHasher));
    }

    /**
     * 测试：验证错误密码返回 false
     */
    public function test_verify_wrong_password_returns_false(): void
    {
        $password = Password::fromPlainText('password123', $this->passwordHasher);

        $this->assertFalse($password->verify('wrongpassword', $this->passwordHasher));
    }

    /**
     * 测试：__toString 返回哈希值
     */
    public function test_to_string_returns_hashed_value(): void
    {
        $password = Password::fromPlainText('password123', $this->passwordHasher);

        $this->assertEquals($password->getValue(), (string) $password);
    }
}
