<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities\Concerns;

/** 非空断言 trait：为实体的必填字段提供统一的非空校验。 */
trait AssertsNotBlank
{
    /** 校验字符串非空白（去空格后非空），不通过抛 InvalidArgumentException。 */
    protected static function assertNotBlank(string $value, string $field): void
    {
        if (trim($value) === '') {
            throw new \InvalidArgumentException($field.'不能为空');
        }
    }
}
