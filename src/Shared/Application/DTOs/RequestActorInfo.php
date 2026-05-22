<?php

declare(strict_types=1);

namespace Shared\Application\DTOs;

/**
 * 当前请求的操作者和来源信息。
 */
readonly class RequestActorInfo
{
    public function __construct(
        public ?int $operatorId = null,
        public string $operatorName = '',
        public ?string $ip = null,
        public ?string $userAgent = null,
        public ?string $requestId = null
    ) {}
}
