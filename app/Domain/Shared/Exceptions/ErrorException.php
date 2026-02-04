<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

/**
 * 错误级业务异常
 *
 * 用于需要关注的严重错误，日志记录为 error 级别。
 *
 * 适用场景:
 * - 数据库操作错误
 * - 服务繁忙
 * - 第三方服务调用失败
 * - 系统内部错误
 * - 操作失败（需要排查原因）
 *
 * 使用示例:
 * throw new ErrorException(SystemErrorCode::DB_QUERY_ERROR, '数据库查询失败');
 * throw new ErrorException(SystemErrorCode::SERVICE_BUSY);
 */
class ErrorException extends BusinessException
{
    /**
     * 获取日志级别
     */
    public function getLogLevel(): string
    {
        return 'error';
    }
}
