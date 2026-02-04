<?php

declare(strict_types=1);

namespace Modules\System\Domain\ValueObjects;

/**
 * 用户ID值对象
 */
final readonly class UserId
{
    public function __construct(
        private int $value
    ) {
        if ($value <= 0) {
            throw new \InvalidArgumentException('用户ID必须大于0');
        }
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function equals(UserId $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }
}
