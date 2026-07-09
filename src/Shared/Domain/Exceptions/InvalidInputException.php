<?php

declare(strict_types=1);

namespace Shared\Domain\Exceptions;

use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;
use Throwable;

/**
 * 输入校验异常：Domain/Application 层手动抛出的参数校验失败。
 *
 * 继承 BusinessException 默认行为（getLogLevel() = null，不记录应用日志），
 * 避免高频的校验失败刷屏 warning。与 Laravel 的 Illuminate\Validation\ValidationException
 * （由 FormRequest 自动抛出、走独立 render 分支）区分。
 */
class InvalidInputException extends BusinessException
{
    public function __construct(?string $message = null, mixed $data = null, ?Throwable $previous = null)
    {
        parent::__construct(SystemErrorCode::PARAM_INVALID, $message, $data, 400, $previous);
    }
}
