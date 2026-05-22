<?php

declare(strict_types=1);

namespace Modules\System\Domain\ValueObjects;

/**
 * 邮箱值对象
 */
final readonly class Email
{
    public function __construct(
        private string $value
    ) {
        if ($value !== '' && ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('邮箱格式不正确');
        }
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(Email $other): bool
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
