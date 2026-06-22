<?php

declare(strict_types=1);

namespace Modules\Common\Domain\ValueObjects;

use Shared\Domain\ValueObjects\DomainIdInterface;

/**
 * 配置ID值对象
 */
final readonly class ConfigId implements DomainIdInterface
{
    /**
     * 构造配置ID，必须为正整数。
     */
    public function __construct(
        private int $value
    ) {
        if ($value <= 0) {
            throw new \InvalidArgumentException('配置ID必须大于0');
        }
    }

    /** 获取原始整数值 */
    public function getValue(): int
    {
        return $this->value;
    }

    /** 与另一ID比较相等性 */
    public function equals(ConfigId $other): bool
    {
        return $this->value === $other->value;
    }

    /** 字符串化（用于日志、缓存键等） */
    public function __toString(): string
    {
        return (string) $this->value;
    }
}
