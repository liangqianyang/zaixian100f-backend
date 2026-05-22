<?php

declare(strict_types=1);

namespace Modules\System\Domain\ValueObjects;

use Shared\Domain\ValueObjects\DomainIdInterface;

/**
 * 菜单ID值对象
 */
final readonly class MenuId implements DomainIdInterface
{
    public function __construct(
        private int $value
    ) {
        if ($value < 0) {
            throw new \InvalidArgumentException('菜单ID不能为负数');
        }
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function equals(MenuId $other): bool
    {
        return $this->value === $other->value;
    }

    public function isRoot(): bool
    {
        return $this->value === 0;
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }
}
