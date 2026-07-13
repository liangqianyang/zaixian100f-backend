<?php

declare(strict_types=1);

namespace Modules\Common\Application\Ports\Outbound;

/**
 * 对象存储端口：为客户端直传生成受限的上传凭证。
 */
interface ObjectStorageInterface
{
    /**
     * 创建指定目录下的直传上传 Policy。
     *
     * @return array<string, int|string>
     */
    public function createUploadPolicy(string $directory): array;
}
