<?php

declare(strict_types=1);

namespace Shared\Application\Queries;

use Shared\Domain\OperationLogs\BusinessDomain;
use Shared\Domain\OperationLogs\OperationAction;

readonly class OperationLogQuery
{
    public function __construct(
        public ?BusinessDomain $businessDomain = null,
        public ?string $businessType = null,
        public ?string $businessId = null,
        public ?OperationAction $action = null,
        public ?int $operatorId = null,
        public ?string $targetType = null,
        public ?string $targetId = null,
        public ?string $keyword = null,
        public ?string $startTime = null,
        public ?string $endTime = null,
        public int $page = 1,
        public int $perPage = 15
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return array_filter([
            'business_domain' => $this->businessDomain?->value,
            'business_type' => $this->businessType,
            'business_id' => $this->businessId,
            'action' => $this->action?->value,
            'operator_id' => $this->operatorId,
            'target_type' => $this->targetType,
            'target_id' => $this->targetId,
            'keyword' => $this->keyword,
            'start_time' => $this->startTime,
            'end_time' => $this->endTime,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
