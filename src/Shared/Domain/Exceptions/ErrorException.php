<?php

declare(strict_types=1);

namespace Shared\Domain\Exceptions;

use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;

/**
 * 错误级业务异常:记录 error 级别日志(需运维关注/排查)。
 *
 * 适用场景:
 * - 数据库错误(500)
 * - 服务繁忙(503)
 * - 操作失败(需要排查)
 * - 第三方服务调用失败、系统内部错误等
 *
 * 使用示例:
 * throw ErrorException::dbError('数据库查询失败');
 * throw ErrorException::serviceBusy();
 * throw ErrorException::operationFailed();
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

    /** 快捷构造:操作失败(响应 400,记 error)。 */
    public static function operationFailed(?string $message = null): OperationFailedException
    {
        return new OperationFailedException($message);
    }

    /** 快捷构造:数据库错误(响应 500,记 error)。 */
    public static function dbError(?string $message = null): self
    {
        return new self(SystemErrorCode::DB_QUERY_ERROR, $message, null, 500);
    }

    /** 快捷构造:服务繁忙(响应 503,记 error)。 */
    public static function serviceBusy(?string $message = null): self
    {
        return new self(SystemErrorCode::SERVICE_BUSY, $message, null, 503);
    }
}
