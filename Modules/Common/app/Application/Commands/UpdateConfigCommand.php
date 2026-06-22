<?php

declare(strict_types=1);

namespace Modules\Common\Application\Commands;

/**
 * 更新配置命令。所有字段可空，null 表示不修改该字段。
 */
readonly class UpdateConfigCommand
{
    public function __construct(
        public ?string $value = null,
        public ?bool $isSecret = null,
        public ?int $type = null,
        public ?string $description = null,
    ) {}

    /** 由请求数据构造命令，未提供的字段保持 null（不修改）。 */
    public static function fromArray(array $data): self
    {
        return new self(
            value: array_key_exists('value', $data) ? (string) $data['value'] : null,
            isSecret: array_key_exists('is_secret', $data) ? (bool) $data['is_secret'] : null,
            type: array_key_exists('type', $data) ? (int) $data['type'] : null,
            description: array_key_exists('description', $data) ? (string) $data['description'] : null,
        );
    }
}
