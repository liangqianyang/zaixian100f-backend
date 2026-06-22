<?php

declare(strict_types=1);

namespace Modules\System\Domain\ValueObjects;

use Shared\Domain\ValueObjects\DomainIdInterface;

/**
 * 角色ID值对象
 */
final readonly class RoleId implements DomainIdInterface
{
    /** 构造角色 id 值对象；必须大于 0。 */
    public function __construct(
        private int $value
    ) {
        if ($value <= 0) {
            throw new \InvalidArgumentException('角色ID必须大于0');
        }
    }

    /** 获取原始数值。 */
    public function getValue(): int
    {
        return $this->value;
    }

    /** 与另一个角色 id 判等。 */
    public function equals(RoleId $other): bool
    {
        return $this->value === $other->value;
    }

    /** 字符串化。 */
    public function __toString(): string
    {
        return (string) $this->value;
    }
}
