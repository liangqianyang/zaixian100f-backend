<?php

declare(strict_types=1);

namespace Shared\Interfaces\Attributes;

use Attribute;

/**
 * 权限注解
 */
#[Attribute(Attribute::TARGET_METHOD)]
class Permission
{
    public function __construct(
        public string $code,
        public string $name,
        public string $menuCode = '',
        public string $description = '',
    ) {}
}
