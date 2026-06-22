<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\System\Domain\Entities\Role;

/**
 * 角色资源：将 Role 实体转为接口输出数组。
 *
 * @property Role $resource
 */
class RoleResource extends JsonResource
{
    /**
     * 转为输出数组（含权限 id 列表与时间戳格式化）。
     *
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
