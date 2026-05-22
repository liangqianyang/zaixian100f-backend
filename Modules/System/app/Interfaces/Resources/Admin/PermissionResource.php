<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\System\Domain\Entities\Permission;

/**
 * @property Permission $resource
 */
class PermissionResource extends JsonResource
{
    /** @var array<int, string> */
    private array $menuNameCache = [];

    /**
     * @param  array<int, string>  $menuNameCache
     */
    public function setMenuNameCache(array $menuNameCache): self
    {
        $this->menuNameCache = $menuNameCache;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $menuId = $this->resource->getMenuId()->getValue();

        return [
            'id' => $this->resource->getId()?->getValue(),
            'name' => $this->resource->getName(),
            'code' => $this->resource->getCode(),
            'menu_id' => $menuId,
            'menu_name' => $this->menuNameCache[$menuId] ?? '',
            'description' => $this->resource->getDescription(),
            'type' => $this->resource->getType(),
            'path' => $this->resource->getPath(),
            'method' => $this->resource->getMethod(),
            'sort' => $this->resource->getSort(),
            'status' => $this->resource->getStatus()->getValue(),
            'created_at' => $this->resource->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $this->resource->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}
