<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Resources\Admin;

use Modules\System\Domain\Entities\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Role $resource
 */
class RoleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->getId()?->getValue(),
            'name' => $this->resource->getName(),
            'description' => $this->resource->getDescription(),
            'sort' => $this->resource->getSort(),
            'status' => $this->resource->getStatus()->getValue(),
            'permission_ids' => $this->resource->getPermissionIds(),
            'created_at' => $this->resource->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $this->resource->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}
