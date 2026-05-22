<?php

declare(strict_types=1);

namespace Shared\Application\Commands;

use Shared\Domain\OperationLogs\BusinessDomain;
use Shared\Domain\OperationLogs\OperationAction;

/**
 * 记录操作日志命令。
 */
readonly class RecordOperationLogCommand
{
    /**
     * @param  array<string, mixed>  $beforeValues
     * @param  array<string, mixed>  $afterValues
     * @param  array<string, array{before: mixed, after: mixed}>|null  $changedValues
     */
    public function __construct(
        public BusinessDomain $businessDomain,
        public string $businessType,
        public OperationAction $action,
        public string $description,
        public ?string $businessId = null,
        public ?int $operatorId = null,
        public string $operatorName = '',
        public ?string $targetType = null,
        public ?string $targetId = null,
        public array $beforeValues = [],
        public array $afterValues = [],
        public ?array $changedValues = null,
        public ?string $ip = null,
        public ?string $userAgent = null,
        public ?string $requestId = null
    ) {}
}
