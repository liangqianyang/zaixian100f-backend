<?php

declare(strict_types=1);

namespace Shared\Domain\BehaviorLogs;

/**
 * 系统行为类型。
 */
enum BehaviorType: string
{
    case BACKEND_LOGIN = 'backend_login';
    case BACKEND_LOGOUT = 'backend_logout';
    case API_ACCESS = 'api_access';

    public function label(): string
    {
        return match ($this) {
            self::BACKEND_LOGIN => '登录后台',
            self::BACKEND_LOGOUT => '退出后台',
            self::API_ACCESS => '访问接口',
        };
    }
}
