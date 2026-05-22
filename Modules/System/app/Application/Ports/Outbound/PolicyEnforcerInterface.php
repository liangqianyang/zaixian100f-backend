<?php

declare(strict_types=1);

namespace Modules\System\Application\Ports\Outbound;

/**
 * 权限策略执行器
 */
interface PolicyEnforcerInterface
{
    /**
     * 判断用户是否拥有指定权限策略
     */
    public function enforcePermission(int $userId, int $permissionId): bool;
}
