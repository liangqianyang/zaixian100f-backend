<?php

declare(strict_types=1);

namespace Modules\System\Domain\ValueObjects;

/**
 * 状态值对象
 */
final readonly class Status
{
    public const int ENABLED = 1;

    public const int DISABLED = 0;

    public function __construct(
        private int $value
    ) {
        if (! in_array($value, [self::ENABLED, self::DISABLED], true)) {
            throw new \InvalidArgumentException('状态值不正确');
        }
    }

    public static function enabled(): self
    {
        return new self(self::ENABLED);
    }

    public static function disabled(): self
    {
        return new self(self::DISABLED);
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function isEnabled(): bool
    {
        return $this->value === self::ENABLED;
    }

    public function isDisabled(): bool
    {
        return $this->value === self::DISABLED;
    }

    public function equals(Status $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }
}
