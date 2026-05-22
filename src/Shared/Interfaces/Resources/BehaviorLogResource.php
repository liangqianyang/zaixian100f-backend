<?php

declare(strict_types=1);

namespace Shared\Interfaces\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Shared\Domain\BehaviorLogs\BehaviorLog;
use Shared\Domain\BehaviorLogs\BehaviorTypeLabel;

/**
 * @property BehaviorLog $resource
 */
class BehaviorLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->getId(),
            'action_name' => $this->resource->getActionName(),
            'action_name_label' => $this->resource->getActionLabel() ?: BehaviorTypeLabel::resolve($this->resource->getActionName()),
            'user_id' => $this->resource->getUserId(),
            'user_name' => $this->resource->getUserName(),
            'path' => $this->resource->getPath(),
            'method' => $this->resource->getMethod(),
            'status_code' => $this->resource->getStatusCode(),
            'request_id' => $this->resource->getRequestId(),
            'data' => $this->resource->getData(),
            'ip' => $this->resource->getIp(),
            'user_agent' => $this->resource->getUserAgent(),
            'created_at' => $this->resource->getCreatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}
