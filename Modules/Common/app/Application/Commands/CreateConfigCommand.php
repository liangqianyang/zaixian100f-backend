<?php

declare(strict_types=1);

namespace Modules\Common\Application\Commands;

/** 创建配置命令。 */
readonly class CreateConfigCommand
{
    public function __construct(
        public int $env,
        public string $group,
        public string $key,
        public string $value = '',
        public bool $isSecret = false,
        public ?int $type = null,
        public string $description = '',
    ) {}

    /** 由请求数据构造命令，缺失字段使用默认值。 */
    public static function fromArray(array $data): self
    {
        return new self(
            env: (int) ($data['env'] ?? 0),
            group: (string) $data['group'],
            key: (string) $data['key'],
            value: (string) ($data['value'] ?? ''),
            isSecret: (bool) ($data['is_secret'] ?? false),
            type: isset($data['type']) ? (int) $data['type'] : null,
            description: (string) ($data['description'] ?? ''),
        );
    }
}
