<?php

declare(strict_types=1);

namespace Modules\System\Domain\ValueObjects;

/**
 * 角色ID值对象
 */
final readonly class RoleId
{
    public function __construct(
        private int $value
    ) {
        if ($value <= 0) {
            throw new \InvalidArgumentException('角色ID必须大于0');
        }
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function equals(RoleId $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }
}
