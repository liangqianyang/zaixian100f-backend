<?php

declare(strict_types=1);

namespace Shared\Interfaces\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Shared\Domain\OperationLogs\BusinessTypeLabel;
use Shared\Domain\OperationLogs\OperationLog;

/**
 * @property OperationLog $resource
 */
class OperationLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->getId(),
            'business_domain' => $this->resource->getBusinessDomain()->value,
            'business_domain_label' => $this->resource->getBusinessDomain()->label(),
            'business_type' => $this->resource->getBusinessType(),
            'business_type_label' => BusinessTypeLabel::resolve(
                $this->resource->getBusinessDomain(),
                $this->resource->getBusinessType()
            ),
            'business_id' => $this->resource->getBusinessId(),
            'action' => $this->resource->getAction()->value,
            'action_label' => $this->resource->getAction()->label(),
            'description' => $this->resource->getDescription(),
            'operator_id' => $this->resource->getOperatorId(),
            'operator_name' => $this->resource->getOperatorName(),
            'target_type' => $this->resource->getTargetType(),
            'target_type_label' => $this->targetTypeLabel(),
            'target_id' => $this->resource->getTargetId(),
            'before_values' => $this->resource->getBeforeValues(),
            'after_values' => $this->resource->getAfterValues(),
            'changed_values' => $this->resource->getChangedValues(),
            'ip' => $this->resource->getIp(),
            'user_agent' => $this->resource->getUserAgent(),
            'request_id' => $this->resource->getRequestId(),
            'created_at' => $this->resource->getCreatedAt()?->format('Y-m-d H:i:s'),
        ];
    }

    private function targetTypeLabel(): string
    {
        $targetType = $this->resource->getTargetType();
        if ($targetType === null || $targetType === '') {
            return '';
        }

        return BusinessTypeLabel::resolve($this->resource->getBusinessDomain(), $targetType);
    }
}
