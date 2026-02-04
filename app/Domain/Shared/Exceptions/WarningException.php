<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

/**
 * 警告级业务异常
 *
 * 用于可预期的业务错误，日志记录为 warning 级别。
 *
 * 适用场景:
 * - 参数校验失败
 * - 数据不存在
 * - 数据已存在
 * - 业务规则校验失败
 * - 权限不足
 * - 认证失败
 *
 * 使用示例:
 * throw new WarningException(SystemErrorCode::PARAM_INVALID, '用户名不能为空');
 * throw new WarningException(SystemErrorCode::DATA_NOT_FOUND);
 */
class WarningException extends BusinessException
{
    /**
     * 获取日志级别
     */
    public function getLogLevel(): string
    {
        return 'warning';
    }
}
