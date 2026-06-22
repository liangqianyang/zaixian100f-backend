<?php

declare(strict_types=1);

namespace Modules\Common\Interfaces\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Common\Domain\Entities\Config;

/**
 * @property Config $resource
 */
class ConfigResource extends JsonResource
{
    /**
     * 序列化配置为 API 输出；敏感项 value 经掩码处理。
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->getId()?->getValue(),
            'env' => $this->resource->getEnv()->value,
            'env_label' => $this->resource->getEnv()->label(),
            'group' => $this->resource->getGroup(),
            'key' => $this->resource->getKey(),
            'value' => $this->maskedValue(),
            'is_secret' => $this->resource->isSecret(),
            'type' => $this->resource->getType()->value,
            'type_label' => $this->resource->getType()->label(),
            'description' => $this->resource->getDescription(),
            'created_at' => $this->resource->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updated_at' => $this->resource->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * 敏感配置掩码输出，永不回显明文。
     */
    private function maskedValue(): string
    {
        $value = $this->resource->getValue();

        if (! $this->resource->isSecret()) {
            return $value;
        }

        $len = mb_strlen($value);
        if ($len === 0) {
            return '';
        }
        if ($len <= 6) {
            return str_repeat('*', $len);
        }

        return mb_substr($value, 0, 4).'****'.mb_substr($value, -2);
    }
}
