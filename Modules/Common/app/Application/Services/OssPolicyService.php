<?php

declare(strict_types=1);

namespace Modules\Common\Application\Services;

use Modules\Common\Application\Ports\Outbound\ObjectStorageInterface;

/**
 * OSS 上传 Policy 应用服务：统一限定客户端直传的对象目录。
 */
readonly class OssPolicyService
{
    /** 注入对象存储直传凭证生成端口。 */
    public function __construct(
        private ObjectStorageInterface $objectStorage,
    ) {}

    /**
     * 获取当天附件目录的 OSS 直传凭证，客户端无法指定或扩大上传前缀。
     *
     * @return array<string, int|string>
     */
    public function getUploadPolicy(): array
    {
        return $this->objectStorage->createUploadPolicy(date('Ymd'));
    }
}
