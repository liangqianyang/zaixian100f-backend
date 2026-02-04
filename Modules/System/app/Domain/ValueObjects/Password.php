<?php

declare(strict_types=1);

namespace Modules\System\Domain\ValueObjects;

use Illuminate\Support\Facades\Hash;

/**
 * 密码值对象
 */
final readonly class Password
{
    private function __construct(
        private string $hashedValue
    ) {
    }

    /**
     * 从明文密码创建
     */
    public static function fromPlainText(string $plainPassword): self
    {
        if (strlen($plainPassword) < 6) {
            throw new \InvalidArgumentException('密码长度不能少于6位');
        }

        return new self(Hash::make($plainPassword));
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
    public function verify(string $plainPassword): bool
    {
        return Hash::check($plainPassword, $this->hashedValue);
    }

    public function __toString(): string
    {
        return $this->hashedValue;
    }
}
