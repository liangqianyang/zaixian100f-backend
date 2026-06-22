<?php

declare(strict_types=1);

namespace Modules\System\Domain\ValueObjects;

use Modules\System\Domain\Contracts\PasswordHasherInterface;

/**
 * 密码值对象
 */
final readonly class Password
{
    /** 私有构造：只能经工厂方法创建，确保只持有哈希值、不持有明文。 */
    private function __construct(
        private string $hashedValue
    ) {}

    /**
     * 从明文密码创建：校验长度后由哈希器生成哈希值。
     */
    public static function fromPlainText(string $plainPassword, PasswordHasherInterface $passwordHasher): self
    {
        if (strlen($plainPassword) < 6) {
            throw new \InvalidArgumentException('密码长度不能少于6位');
        }

        return new self($passwordHasher->make($plainPassword));
    }

    /** 从已哈希的密码创建（如从仓储加载时）。 */
    public static function fromHash(string $hashedPassword): self
    {
        return new self($hashedPassword);
    }

    /** 获取哈希值。 */
    public function getValue(): string
    {
        return $this->hashedValue;
    }

    /** 用哈希器校验明文密码是否匹配当前哈希值。 */
    public function verify(string $plainPassword, PasswordHasherInterface $passwordHasher): bool
    {
        return $passwordHasher->check($plainPassword, $this->hashedValue);
    }

    /** 字符串化（返回哈希值）。 */
    public function __toString(): string
    {
        return $this->hashedValue;
    }
}
