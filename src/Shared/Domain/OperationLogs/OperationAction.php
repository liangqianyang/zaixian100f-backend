<?php

declare(strict_types=1);

namespace Shared\Domain\OperationLogs;

/**
 * 操作类型。
 */
enum OperationAction: string
{
    case CREATE = 'create';
    case UPDATE = 'update';
    case DELETE = 'delete';
    case ENABLE = 'enable';
    case DISABLE = 'disable';
    case ASSIGN = 'assign';
    case SYNC = 'sync';
    case LOGIN = 'login';
    case LOGOUT = 'logout';

    public function label(): string
    {
        return match ($this) {
            self::CREATE => '创建',
            self::UPDATE => '更新',
            self::DELETE => '删除',
            self::ENABLE => '启用',
            self::DISABLE => '禁用',
            self::ASSIGN => '分配',
            self::SYNC => '同步',
            self::LOGIN => '登录',
            self::LOGOUT => '退出',
        };
    }
}
