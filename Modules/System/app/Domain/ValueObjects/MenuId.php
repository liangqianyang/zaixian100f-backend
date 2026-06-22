<?php

declare(strict_types=1);

namespace Modules\System\Domain\ValueObjects;

use Shared\Domain\ValueObjects\DomainIdInterface;

/**
 * 菜单ID值对象
 */
final readonly class MenuId implements DomainIdInterface
{
    /** 构造菜单 id 值对象；0 表示根级，负数非法。 */
    public function __construct(
        private int $value
    ) {
        if ($value < 0) {
            throw new \InvalidArgumentException('菜单ID不能为负数');
        }
    }

    /** 获取原始数值。 */
    public function getValue(): int
    {
        return $this->value;
    }

    /** 与另一个菜单 id 判等。 */
    public function equals(MenuId $other): bool
    {
        return $this->value === $other->value;
    }

    /** 是否为根级（值为 0）。 */
    public function isRoot(): bool
    {
        return $this->value === 0;
    }

    /** 字符串化。 */
    public function __toString(): string
    {
        return (string) $this->value;
    }
}
