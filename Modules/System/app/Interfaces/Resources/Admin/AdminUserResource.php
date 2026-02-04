<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Resources\Admin;

use Modules\System\Domain\Entities\AdminUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property AdminUser $resource
 */
class AdminUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->getId()?->getValue(),
            'username' => $this->resource->getUsername(),
            'realname' => $this->resource->getRealname(),
            'email' => $this->resource->getEmail()->getValue(),
            'phone' => $this->resource->getPhone()->getValue(),
            'avatar' => $this->resource->getAvatar(),
            'status' => $this->resource->getStatus()->getValue(),
            'role_ids' => $this->resource->getRoleIds(),
            'created_at' => $this->resource->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $this->resource->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}
