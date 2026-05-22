<?php

declare(strict_types=1);

namespace Shared\Domain\OperationLogs;

/**
 * 操作日志业务域。
 */
enum BusinessDomain: string
{
    case SYSTEM = 'system';
    case COURSE = 'course';
    case QUESTION_BANK = 'question_bank';
    case EXAM = 'exam';
    case ORDER = 'order';
    case PAYMENT = 'payment';

    public function label(): string
    {
        return match ($this) {
            self::SYSTEM => '系统管理',
            self::COURSE => '课程管理',
            self::QUESTION_BANK => '题库管理',
            self::EXAM => '考试管理',
            self::ORDER => '订单管理',
            self::PAYMENT => '支付管理',
        };
    }
}
