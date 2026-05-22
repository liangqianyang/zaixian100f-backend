<?php

declare(strict_types=1);

namespace Modules\System\Domain\ValueObjects;

use Shared\Domain\ValueObjects\DomainIdInterface;

/**
 * 权限ID值对象
 */
final readonly class PermissionId implements DomainIdInterface
{
    public function __construct(
        private int $value
    ) {
        if ($value <= 0) {
            throw new \InvalidArgumentException('权限ID必须大于0');
        }
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function equals(PermissionId $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }
}
