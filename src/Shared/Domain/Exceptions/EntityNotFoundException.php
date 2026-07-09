<?php

declare(strict_types=1);

namespace Shared\Domain\Exceptions;

use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;
use Throwable;

/**
 * 实体不存在异常。
 */
class EntityNotFoundException extends BusinessException
{
    public function __construct(?string $message = null, mixed $data = null, ?Throwable $previous = null)
    {
        parent::__construct(SystemErrorCode::DATA_NOT_FOUND, $message, $data, 404, $previous);
    }
}
