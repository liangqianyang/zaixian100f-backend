<?php

declare(strict_types=1);

namespace Modules\System\Domain\ValueObjects;

use Shared\Domain\ValueObjects\DomainIdInterface;

/**
 * 权限ID值对象
 */
final readonly class PermissionId implements DomainIdInterface
{
    /** 构造权限 id 值对象；必须大于 0。 */
    public function __construct(
        private int $value
    ) {
        if ($value <= 0) {
            throw new \InvalidArgumentException('权限ID必须大于0');
        }
    }

    /** 获取原始数值。 */
    public function getValue(): int
    {
        return $this->value;
    }

    /** 与另一个权限 id 判等。 */
    public function equals(PermissionId $other): bool
    {
        return $this->value === $other->value;
    }

    /** 字符串化。 */
    public function __toString(): string
    {
        return (string) $this->value;
    }
}
