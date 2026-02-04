<?php

declare(strict_types=1);

namespace Modules\System\Shared\Attributes;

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
        public int $type = 2, // 1按钮操作 2接口访问
    ) {
    }
}
