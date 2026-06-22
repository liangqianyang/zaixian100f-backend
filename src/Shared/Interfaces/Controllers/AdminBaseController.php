<?php

declare(strict_types=1);

namespace Shared\Interfaces\Controllers;

use Shared\Interfaces\Controllers\Concerns\ResolvesRequestActorInfo;

/**
 * 后台端 Controller 基类。
 *
 * 在 BaseController（响应辅助）之上，补充后台请求上下文：
 *  - 当前管理员（来自后台 JWT，api guard，JwtAuthMiddleware 已解析）
 *  - 当前机构（来自 BindCurrentOrganization 中间件，P0 待落地）
 *
 * 所有后台 Controller 应继承本类，前台/学员端 Controller 继承 ApiBaseController。
 */
abstract class AdminBaseController extends BaseController
{
    use ResolvesRequestActorInfo;

    /**
     * 当前登录管理员 ID（后台 JWT，api guard）。
     */
    protected function currentAdminId(): ?int
    {
        $id = auth('api')->id();

        return $id === null ? null : (int) $id;
    }

    /**
     * 当前机构 ID。
     *
     * TODO(P0): 待 TenantContext + BindCurrentOrganization 中间件落地后，
     * 改为 return app(\Modules\Common\Application\Services\TenantContext::class)->organizationId();
     */
    protected function currentOrganizationId(): int
    {
        return (int) (request()->header('X-Organization-Id') ?? 0);
    }
}
