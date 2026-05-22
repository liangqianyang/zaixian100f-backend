<?php

declare(strict_types=1);

namespace Shared\Domain\Exceptions\ErrorCode;

use Shared\Domain\Exceptions\ErrorCodeInterface;

/**
 * 审计/操作日志错误码 (12xxxx)。
 */
enum AuditErrorCode: int implements ErrorCodeInterface
{
    case OPERATION_LOG_WRITE_FAILED = 120001;
    case OPERATION_LOG_NOT_FOUND = 120002;
    case OPERATION_LOG_DOMAIN_INVALID = 120003;
    case BEHAVIOR_LOG_NOT_FOUND = 120004;
    case BEHAVIOR_LOG_DOMAIN_INVALID = 120005;

    public function getCode(): int
    {
        return $this->value;
    }

    public function getMessage(): string
    {
        return match ($this) {
            self::OPERATION_LOG_WRITE_FAILED => '操作日志写入失败',
            self::OPERATION_LOG_NOT_FOUND => '操作日志不存在',
            self::OPERATION_LOG_DOMAIN_INVALID => '操作日志业务域无效',
            self::BEHAVIOR_LOG_NOT_FOUND => '行为日志不存在',
            self::BEHAVIOR_LOG_DOMAIN_INVALID => '行为日志业务域无效',
        };
    }
}
