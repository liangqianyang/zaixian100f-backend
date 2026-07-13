<?php

declare(strict_types=1);

namespace Modules\Common\Interfaces\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Common\Application\Services\OssPolicyService;
use Shared\Interfaces\Attributes\Permission;
use Shared\Interfaces\Controllers\AdminBaseController;

/**
 * OSS 直传控制器。
 */
class OssController extends AdminBaseController
{
    /** 注入 OSS Policy 应用服务。 */
    public function __construct(
        private readonly OssPolicyService $ossPolicyService,
    ) {}

    /**
     * 返回当前管理员可用的 OSS 直传 Policy。
     */
    #[Permission(code: 'common:oss:policy', name: '获取 OSS 上传凭证', menuCode: 'common:oss')]
    public function policy(): JsonResponse
    {
        return $this->success($this->ossPolicyService->getUploadPolicy());
    }
}
