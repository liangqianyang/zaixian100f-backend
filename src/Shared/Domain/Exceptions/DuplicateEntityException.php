<?php

declare(strict_types=1);

namespace Shared\Domain\Exceptions;

use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;
use Throwable;

/**
 * 实体重复异常。
 */
class DuplicateEntityException extends BusinessException
{
    public function __construct(?string $message = null, mixed $data = null, ?Throwable $previous = null)
    {
        parent::__construct(SystemErrorCode::DATA_ALREADY_EXISTS, $message, $data, 400, $previous);
    }
}
