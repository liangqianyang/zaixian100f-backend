<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Authorization;

use Modules\System\Application\Ports\Outbound\PolicyEnforcerInterface;

/**
 * Casbin 权限策略执行器
 */
readonly class CasbinPolicyEnforcer implements PolicyEnforcerInterface
{
    public function __construct(private CasbinManager $casbinManager) {}

    public function enforcePermission(int $userId, int $permissionId): bool
    {
        return $this->casbinManager->enforce(
            'user_'.$userId,
            'permission_'.$permissionId,
            '*'
        );
    }
}
