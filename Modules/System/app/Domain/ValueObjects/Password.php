<?php

declare(strict_types=1);

namespace Modules\System\Domain\ValueObjects;

use Modules\System\Domain\Contracts\PasswordHasherInterface;

/**
 * 密码值对象
 */
final readonly class Password
{
    private function __construct(
        private string $hashedValue
    ) {}

    /**
     * 从明文密码创建
     */
    public static function fromPlainText(string $plainPassword, PasswordHasherInterface $passwordHasher): self
    {
        if (strlen($plainPassword) < 6) {
            throw new \InvalidArgumentException('密码长度不能少于6位');
        }

        return new self($passwordHasher->make($plainPassword));
    }

    /**
     * 从已哈希的密码创建
     */
    public static function fromHash(string $hashedPassword): self
    {
        return new self($hashedPassword);
    }

    public function getValue(): string
    {
        return $this->hashedValue;
    }

    /**
     * 验证密码
     */
    public function verify(string $plainPassword, PasswordHasherInterface $passwordHasher): bool
    {
        return $passwordHasher->check($plainPassword, $this->hashedValue);
    }

    public function __toString(): string
    {
        return $this->hashedValue;
    }
}
