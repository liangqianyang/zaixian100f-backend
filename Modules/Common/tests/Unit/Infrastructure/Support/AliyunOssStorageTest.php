<?php

declare(strict_types=1);

namespace Modules\Common\Tests\Unit\Infrastructure\Support;

use Modules\Common\Application\Services\ConfigService;
use Modules\Common\Infrastructure\Support\AliOssStorage;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AliyunOssStorageTest extends TestCase
{
    private ConfigService&MockObject $configService;

    /** 初始化配置服务替身。 */
    protected function setUp(): void
    {
        $this->configService = $this->createMock(ConfigService::class);
    }

    /** 测试：生成的 Policy 限制目录、文件类型、文件大小，并使用密钥签名。 */
    public function test_create_upload_policy_returns_a_signed_and_restricted_policy(): void
    {
        $this->configService->method('getString')->willReturnMap([
            ['oss', 'aliyun_access_key_id_one', 'test-access-key-id'],
            ['oss', 'aliyun_access_key_secret_one', 'test-access-key-secret'],
            ['oss', 'cdn_domain', 'https://upload.example.com'],
        ]);

        $policy = (new AliOssStorage($this->configService))->createUploadPolicy('20260713');
        $decodedPolicy = json_decode(base64_decode((string) $policy['policy'], true), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('test-access-key-id', $policy['accessid']);
        $this->assertSame('https://upload.example.com', $policy['host']);
        $this->assertSame('https://upload.example.com', $policy['cdn_domain']);
        $this->assertSame('20260713/', $policy['dir']);
        $this->assertSame(
            base64_encode(hash_hmac('sha1', (string) $policy['policy'], 'test-access-key-secret', true)),
            $policy['signature']
        );
        $this->assertSame(['content-length-range', 0, 10 * 1024 * 1024], $decodedPolicy['conditions'][0]);
        $this->assertSame(['starts-with', '$key', '20260713/'], $decodedPolicy['conditions'][1]);
        $this->assertSame('$Content-Type', $decodedPolicy['conditions'][2][1]);
        $this->assertContains('image/png', $decodedPolicy['conditions'][2][2]);
    }
}
