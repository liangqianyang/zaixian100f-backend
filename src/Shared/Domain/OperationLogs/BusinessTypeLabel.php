<?php

declare(strict_types=1);

namespace Shared\Domain\OperationLogs;

/**
 * 操作日志业务类型展示名称。
 */
final class BusinessTypeLabel
{
    /**
     * @var array<string, array<string, string>>
     */
    private const array LABELS = [
        'system' => [
            'admin_user' => '用户管理',
            'role' => '角色管理',
            'menu' => '菜单管理',
            'permission' => '权限管理',
            'operation_log' => '操作日志',
        ],
        'course' => [
            'course' => '课程',
            'course_category' => '课程分类',
            'course_chapter' => '课程章节',
            'course_lesson' => '课时',
            'teacher' => '讲师',
        ],
        'question_bank' => [
            'question_bank' => '题库',
            'question' => '试题',
            'question_category' => '题目分类',
            'question_tag' => '题目标签',
        ],
        'exam' => [
            'exam' => '考试',
            'exam_paper' => '试卷',
            'exam_record' => '考试记录',
            'exam_question' => '考题',
        ],
        'order' => [
            'order' => '订单',
            'order_item' => '订单明细',
            'refund_order' => '退款单',
        ],
        'payment' => [
            'payment' => '支付',
            'payment_order' => '支付单',
            'refund' => '退款',
        ],
    ];

    public static function resolve(BusinessDomain $domain, string $businessType): string
    {
        return self::LABELS[$domain->value][$businessType] ?? $businessType;
    }

    /**
     * @return array<string, string>
     */
    public static function options(BusinessDomain $domain): array
    {
        return self::LABELS[$domain->value] ?? [];
    }
}
