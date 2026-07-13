<?php

declare(strict_types=1);

namespace Modules\Common\Infrastructure\Support;

use JsonException;
use Modules\Common\Application\Ports\Outbound\ObjectStorageInterface;
use Modules\Common\Application\Services\ConfigService;
use Shared\Domain\Exceptions\ErrorException;
use Shared\Domain\Exceptions\OperationFailedException;

/**
 * 阿里云 OSS 直传适配器：使用服务端保存的 AccessKey 签发临时 POST Policy。
 */
final readonly class AliOssStorage implements ObjectStorageInterface
{
    private const int POLICY_TTL = 7200;

    private const int MAX_FILE_SIZE = 10 * 1024 * 1024;

    /** @var string[] */
    private const array ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/gif',
        'image/bmp',
        'image/webp',
        'image/x-icon',
        'video/mp4',
        'video/avi',
        'video/quicktime',
        'video/x-flv',
        'video/x-ms-wmv',
        'video/x-m4v',
        'audio/mpeg',
        'audio/mp3',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/zip',
        'application/x-rar-compressed',
        'application/x-7z-compressed',
        'application/gzip',
        'application/x-tar',
        'text/plain',
        'text/csv',
        'application/octet-stream',
    ];

    /** 注入统一配置读取服务，密钥始终保留在服务端。 */
    public function __construct(
        private ConfigService $configService,
    ) {}

    /**
     * 生成 OSS PostObject 所需的 Policy 与签名；Policy 仅允许写入指定目录。
     *
     * @return array<string, int|string>
     *
     * @throws ErrorException
     * @throws JsonException
     * @throws OperationFailedException
     */
    public function createUploadPolicy(string $directory): array
    {
        $directory = $this->normalizeDirectory($directory);
        $expirationTimestamp = time() + self::POLICY_TTL;
        $encodedPolicy = base64_encode(json_encode([
            'expiration' => gmdate('Y-m-d\TH:i:s\Z', $expirationTimestamp),
            'conditions' => [
                ['content-length-range', 0, self::MAX_FILE_SIZE],
                ['starts-with', '$key', $directory],
                ['in', '$Content-Type', self::ALLOWED_MIME_TYPES],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        $accessKeySecret = $this->requiredConfig('aliyun_access_key_secret_one');

        return [
            'accessid' => $this->requiredConfig('aliyun_access_key_id_one'),
            'host' => $this->uploadHost(),
            'policy' => $encodedPolicy,
            'signature' => base64_encode(hash_hmac('sha1', $encodedPolicy, $accessKeySecret, true)),
            'expire' => $expirationTimestamp,
            'dir' => $directory,
            'cdn_domain' => $this->uploadHost(),
        ];
    }

    /**
     * 规范化上传目录，拒绝路径穿越等非对象前缀形式。
     *
     * @throws OperationFailedException
     */
    private function normalizeDirectory(string $directory): string
    {
        $directory = trim($directory, '/');

        if ($directory === '' || ! preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_\/-]*$/', $directory)) {
            throw ErrorException::operationFailed('OSS 上传目录配置无效');
        }

        return $directory.'/';
    }

    /**
     * 读取必须存在的 OSS 配置，避免把空密钥用于签名并返回不可用凭证。
     */
    private function requiredConfig(string $key): string
    {
        $value = $this->configService->getString('oss', $key);
        if ($value === null || trim($value) === '') {
            throw ErrorException::serviceBusy('OSS 配置不完整');
        }

        return trim($value);
    }

    /**
     * 获取已配置的 OSS 上传域名；当前配置的 CDN 域名须已正确 CNAME 到 OSS。
     *
     * @throws ErrorException
     */
    private function uploadHost(): string
    {
        $host = rtrim($this->requiredConfig('cdn_domain'), '/');
        $scheme = parse_url($host, PHP_URL_SCHEME);

        if (filter_var($host, FILTER_VALIDATE_URL) === false || ! in_array($scheme, ['http', 'https'], true)) {
            throw ErrorException::serviceBusy('OSS 上传域名配置无效');
        }

        return $host;
    }
}
