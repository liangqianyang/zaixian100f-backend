<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities\Concerns;

trait AssertsNotBlank
{
    protected static function assertNotBlank(string $value, string $field): void
    {
        if (trim($value) === '') {
            throw new \InvalidArgumentException($field.'不能为空');
        }
    }
}
