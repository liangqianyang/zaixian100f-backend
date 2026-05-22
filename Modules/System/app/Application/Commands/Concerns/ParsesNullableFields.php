<?php

declare(strict_types=1);

namespace Modules\System\Application\Commands\Concerns;

trait ParsesNullableFields
{
    /**
     * @param  array<string, mixed>  $data
     */
    protected static function nullableString(array $data, string $key): ?string
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }

        return (string) $data[$key];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected static function nullableInt(array $data, string $key): ?int
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }

        return (int) $data[$key];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected static function nullableBool(array $data, string $key): ?bool
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }

        return (bool) filter_var($data[$key], FILTER_VALIDATE_BOOL);
    }
}
