<?php

declare(strict_types=1);

namespace Modules\System\Domain\ValueObjects;

/**
 * 手机号值对象
 */
final readonly class Phone
{
    public function __construct(
        private string $value
    ) {
        if ($value !== '' && ! preg_match('/^1[3-9]\d{9}$/', $value)) {
            throw new \InvalidArgumentException('手机号格式不正确');
        }
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(Phone $other): bool
    {
        return $this->value === $other->value;
    }

    public function isEmpty(): bool
    {
        return $this->value === '';
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
