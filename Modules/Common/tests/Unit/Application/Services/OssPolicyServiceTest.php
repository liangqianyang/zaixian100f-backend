<?php

declare(strict_types=1);

namespace Modules\Common\Tests\Unit\Application\Services;

use Modules\Common\Application\Ports\Outbound\ObjectStorageInterface;
use Modules\Common\Application\Services\OssPolicyService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class OssPolicyServiceTest extends TestCase
{
    private ObjectStorageInterface&MockObject $objectStorage;

    /** 初始化对象存储端口替身。 */
    protected function setUp(): void
    {
        $this->objectStorage = $this->createMock(ObjectStorageInterface::class);
    }

    /** 测试：上传凭证固定写入当天目录。 */
    public function test_get_upload_policy_uses_today_as_the_upload_directory(): void
    {
        $this->objectStorage->expects($this->once())
            ->method('createUploadPolicy')
            ->with(date('Ymd'))
            ->willReturn(['dir' => date('Ymd').'/']);

        $service = new OssPolicyService($this->objectStorage);

        $this->assertSame(['dir' => date('Ymd').'/'], $service->getUploadPolicy());
    }
}
