<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Authorization;

use Modules\System\Application\Ports\Outbound\PolicyEnforcerInterface;

/**
 * Casbin 权限策略执行器
 */
readonly class CasbinPolicyEnforcer implements PolicyEnforcerInterface
{
    /** 注入 Casbin 管理器。 */
    public function __construct(private CasbinManager $casbinManager) {}

    /** 通配策略：以 user_{id} 对 permission_{id} 的 * 动作做最终授权判定。 */
    public function enforcePermission(int $userId, int $permissionId): bool
    {
        return $this->casbinManager->enforce(
            'user_'.$userId,
            'permission_'.$permissionId,
            '*'
        );
    }
}
