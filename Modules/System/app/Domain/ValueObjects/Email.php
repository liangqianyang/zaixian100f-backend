<?php

declare(strict_types=1);

namespace Modules\System\Domain\ValueObjects;

/**
 * 邮箱值对象
 */
final readonly class Email
{
    /** 构造邮箱值对象；非空时校验格式，非法抛 InvalidArgumentException。 */
    public function __construct(
        private string $value
    ) {
        if ($value !== '' && ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('邮箱格式不正确');
        }
    }

    /** 获取原始字符串值。 */
    public function getValue(): string
    {
        return $this->value;
    }

    /** 与另一个邮箱值对象判等。 */
    public function equals(Email $other): bool
    {
        return $this->value === $other->value;
    }

    /** 是否为空（未填写邮箱）。 */
    public function isEmpty(): bool
    {
        return $this->value === '';
    }

    /** 字符串化。 */
    public function __toString(): string
    {
        return $this->value;
    }
}
