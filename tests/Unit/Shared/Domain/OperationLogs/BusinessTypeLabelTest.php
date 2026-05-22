<?php

declare(strict_types=1);

namespace Tests\Unit\Shared\Domain\OperationLogs;

use PHPUnit\Framework\TestCase;
use Shared\Domain\OperationLogs\BusinessDomain;
use Shared\Domain\OperationLogs\BusinessTypeLabel;

class BusinessTypeLabelTest extends TestCase
{
    public function test_can_resolve_known_business_type_label(): void
    {
        $this->assertSame(
            '用户管理',
            BusinessTypeLabel::resolve(BusinessDomain::SYSTEM, 'admin_user')
        );

        $this->assertSame(
            '试题',
            BusinessTypeLabel::resolve(BusinessDomain::QUESTION_BANK, 'question')
        );
    }

    public function test_unknown_business_type_returns_original_value(): void
    {
        $this->assertSame(
            'custom_type',
            BusinessTypeLabel::resolve(BusinessDomain::COURSE, 'custom_type')
        );
    }

    public function test_can_get_options_by_domain(): void
    {
        $this->assertSame('角色管理', BusinessTypeLabel::options(BusinessDomain::SYSTEM)['role']);
    }
}
