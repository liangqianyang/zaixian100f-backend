<?php

declare(strict_types=1);

namespace Shared\Domain\Exceptions;

use Shared\Domain\Exceptions\ErrorCode\AuthErrorCode;

/**
 * 警告级业务异常:记录 warning 级别日志。
 *
 * 适用场景:
 * - 权限不足(403)
 * - 认证失败(401)
 *
 * 注意:参数校验、数据不存在/已存在等高频校验类异常走 BusinessException
 * (getLogLevel=null,不记日志),不要用本类,以免校验噪声刷 warning。
 *
 * 使用示例:
 * throw WarningException::forbidden('无操作权限');
 * throw WarningException::unauthorized();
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

    /** 快捷构造:无权限(响应 403,记 warning)。 */
    public static function forbidden(?string $message = null): self
    {
        return new self(AuthErrorCode::PERMISSION_DENIED, $message, null, 403);
    }

    /** 快捷构造:未认证(响应 401,记 warning)。 */
    public static function unauthorized(?string $message = null): self
    {
        return new self(AuthErrorCode::TOKEN_INVALID, $message, null, 401);
    }
}
