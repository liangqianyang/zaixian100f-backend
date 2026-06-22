<?php

declare(strict_types=1);

namespace Modules\System\Domain\ValueObjects;

/**
 * 手机号值对象
 */
final readonly class Phone
{
    /** 构造手机号值对象；非空时校验中国大陆手机号格式，非法抛 InvalidArgumentException。 */
    public function __construct(
        private string $value
    ) {
        if ($value !== '' && ! preg_match('/^1[3-9]\d{9}$/', $value)) {
            throw new \InvalidArgumentException('手机号格式不正确');
        }
    }

    /** 获取原始字符串值。 */
    public function getValue(): string
    {
        return $this->value;
    }

    /** 与另一个手机号值对象判等。 */
    public function equals(Phone $other): bool
    {
        return $this->value === $other->value;
    }

    /** 是否为空（未填写手机号）。 */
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
