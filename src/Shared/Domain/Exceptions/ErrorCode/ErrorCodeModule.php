<?php

declare(strict_types=1);

namespace Shared\Domain\Exceptions\ErrorCode;

/**
 * 全局错误码业务域分段。
 *
 * 编码规则: 6 位数字，前 2 位代表业务域，中间 2 位代表子模块，后 2 位代表序号。
 */
enum ErrorCodeModule: string
{
    case SYSTEM = 'system';
    case AUTH = 'auth';
    case AUDIT = 'audit';
    case COURSE = 'course';
    case QUESTION_BANK = 'question_bank';
    case EXAM = 'exam';
    case ORDER = 'order';
    case PAYMENT = 'payment';

    public function label(): string
    {
        return match ($this) {
            self::SYSTEM => '系统通用',
            self::AUTH => '认证授权',
            self::AUDIT => '审计日志',
            self::COURSE => '课程',
            self::QUESTION_BANK => '题库',
            self::EXAM => '考试',
            self::ORDER => '订单',
            self::PAYMENT => '支付',
        };
    }

    public function start(): int
    {
        return match ($this) {
            self::SYSTEM => 100000,
            self::AUTH => 110000,
            self::AUDIT => 120000,
            self::COURSE => 200000,
            self::QUESTION_BANK => 210000,
            self::EXAM => 220000,
            self::ORDER => 230000,
            self::PAYMENT => 240000,
        };
    }

    public function end(): int
    {
        return $this->start() + 9999;
    }

    public function contains(int $code): bool
    {
        return $code >= $this->start() && $code <= $this->end();
    }
}
