<?php

declare(strict_types=1);

namespace Modules\System\Application\Commands\Concerns;

/**
 * 可空字段解析：用于部分更新命令，区分"未传字段"与"显式传 null"。
 * 借助 array_key_exists 判断键是否存在，从而正确生成 has* 标志位。
 */
trait ParsesNullableFields
{
    /** 取可空字符串：键不存在或为 null 返回 null，否则强转为字符串。 */
    protected static function nullableString(array $data, string $key): ?string
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }

        return (string) $data[$key];
    }

    /** 取可空整数：键不存在或为 null 返回 null，否则强转为整数。 */
    protected static function nullableInt(array $data, string $key): ?int
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }

        return (int) $data[$key];
    }

    /** 取可空布尔：键不存在或为 null 返回 null，否则用 filter_var 宽松解析为布尔。 */
    protected static function nullableBool(array $data, string $key): ?bool
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }

        return (bool) filter_var($data[$key], FILTER_VALIDATE_BOOL);
    }
}
