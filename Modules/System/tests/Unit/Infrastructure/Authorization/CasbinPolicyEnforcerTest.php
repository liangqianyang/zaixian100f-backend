<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Infrastructure\Authorization;

use Modules\System\Infrastructure\Authorization\CasbinManager;
use Modules\System\Infrastructure\Authorization\CasbinPolicyEnforcer;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CasbinPolicyEnforcerTest extends TestCase
{
    private CasbinManager&MockObject $casbinManager;

    protected function setUp(): void
    {
        $this->casbinManager = $this->createMock(CasbinManager::class);
    }

    public function test_enforce_permission_uses_casbin_subject_and_permission_names(): void
    {
        $this->casbinManager->expects($this->once())
            ->method('enforce')
            ->with('user_5', 'permission_9', '*')
            ->willReturn(true);

        $enforcer = new CasbinPolicyEnforcer($this->casbinManager);

        $this->assertTrue($enforcer->enforcePermission(5, 9));
    }
}
