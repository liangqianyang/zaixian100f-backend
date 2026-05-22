<?php

declare(strict_types=1);

namespace Shared\Application\Commands;

/**
 * 记录系统行为日志命令。
 */
readonly class RecordBehaviorLogCommand
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public string $actionName,
        public string $actionLabel = '',
        public int $userId = 0,
        public string $userName = '',
        public string $path = '',
        public string $method = '',
        public int $statusCode = 0,
        public string $requestId = '',
        public array $data = [],
        public ?string $ip = null,
        public string $userAgent = ''
    ) {}
}
