<?php

declare(strict_types=1);

namespace Modules\System\Shared\Enums;

/**
 * 权限类型枚举
 */
enum PermissionType: int
{
    case MENU = 1;
    case BUTTON = 2;
    case API = 3;

    public function label(): string
    {
        return match($this) {
            self::MENU => '菜单访问',
            self::BUTTON => '按钮操作',
            self::API => '接口访问',
        };
    }
}
