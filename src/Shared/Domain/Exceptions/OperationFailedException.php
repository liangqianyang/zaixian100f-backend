<?php

declare(strict_types=1);

namespace Shared\Domain\Exceptions;

use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;
use Throwable;

/**
 * 操作失败异常。
 */
class OperationFailedException extends ErrorException
{
    public function __construct(?string $message = null, mixed $data = null, ?Throwable $previous = null)
    {
        parent::__construct(SystemErrorCode::OPERATION_FAILED, $message, $data, 400, $previous);
    }
}
