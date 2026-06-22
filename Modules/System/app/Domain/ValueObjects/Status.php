<?php

declare(strict_types=1);

namespace Modules\System\Domain\ValueObjects;

/**
 * 状态值对象
 */
final readonly class Status
{
    /** 启用状态数值。 */
    public const int ENABLED = 1;

    /** 禁用状态数值。 */
    public const int DISABLED = 0;

    /** 构造状态值对象；仅允许 ENABLED/DISABLED 两个数值。 */
    public function __construct(
        private int $value
    ) {
        if (! in_array($value, [self::ENABLED, self::DISABLED], true)) {
            throw new \InvalidArgumentException('状态值不正确');
        }
    }

    /** 工厂方法：创建启用状态。 */
    public static function enabled(): self
    {
        return new self(self::ENABLED);
    }

    /** 工厂方法：创建禁用状态。 */
    public static function disabled(): self
    {
        return new self(self::DISABLED);
    }

    /** 获取状态数值。 */
    public function getValue(): int
    {
        return $this->value;
    }

    /** 是否为启用。 */
    public function isEnabled(): bool
    {
        return $this->value === self::ENABLED;
    }

    /** 是否为禁用。 */
    public function isDisabled(): bool
    {
        return $this->value === self::DISABLED;
    }

    /** 与另一个状态判等。 */
    public function equals(Status $other): bool
    {
        return $this->value === $other->value;
    }

    /** 字符串化。 */
    public function __toString(): string
    {
        return (string) $this->value;
    }
}
