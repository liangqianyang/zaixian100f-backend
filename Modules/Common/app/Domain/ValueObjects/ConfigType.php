<?php

declare(strict_types=1);

namespace Modules\Common\Domain\ValueObjects;

/**
 * 配置值类型，读取时据此转型。
 */
enum ConfigType: int
{
    case String = 1;
    case Int = 2;
    case Bool = 3;
    case Json = 4;

    /** 获取类型的中文展示名 */
    public function label(): string
    {
        return match ($this) {
            self::String => '字符串',
            self::Int => '整数',
            self::Bool => '布尔',
            self::Json => 'JSON',
        };
    }

    /**
     * 将存储的字符串值转型为目标类型。
     */
    public function cast(string $value): mixed
    {
        return match ($this) {
            self::String => $value,
            self::Int => (int) $value,
            self::Bool => in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true),
            self::Json => json_decode($value, true),
        };
    }
}
