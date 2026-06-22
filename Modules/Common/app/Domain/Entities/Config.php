<?php

declare(strict_types=1);

namespace Modules\Common\Domain\Entities;

use DateTimeImmutable;
use Modules\Common\Domain\ValueObjects\ConfigEnv;
use Modules\Common\Domain\ValueObjects\ConfigId;
use Modules\Common\Domain\ValueObjects\ConfigType;

/**
 * 系统配置实体。
 *
 * 内存中 value 永远是明文；持久化时是否加密由 Infrastructure 按 isSecret 决定。
 */
class Config
{
    private ?ConfigId $id = null;

    private ConfigEnv $env;

    private string $group;

    private string $key;

    private string $value;

    private bool $isSecret;

    private ConfigType $type;

    private string $description;

    private ?DateTimeImmutable $createdAt = null;

    private ?DateTimeImmutable $updatedAt = null;

    /**
     * 创建配置。type 未传时默认 String。value 在内存中始终为明文。
     */
    public function __construct(
        ConfigEnv $env,
        string $group,
        string $key,
        string $value,
        bool $isSecret = false,
        ?ConfigType $type = null,
        string $description = '',
    ) {
        $this->assertIdentifier($group, $key);

        $this->env = $env;
        $this->group = $group;
        $this->key = $key;
        $this->value = $value;
        $this->isSecret = $isSecret;
        // 未指定类型时按字符串处理
        $this->type = $type ?? ConfigType::String;
        $this->description = $description;
    }

    /**
     * 校验业务键 group/key 非空。
     */
    private function assertIdentifier(string $group, string $key): void
    {
        if ($group === '' || $key === '') {
            throw new \InvalidArgumentException('配置 group/key 不能为空');
        }
    }

    /** 获取ID */
    public function getId(): ?ConfigId
    {
        return $this->id;
    }

    /** 设置ID（持久化后回填） */
    public function setId(ConfigId $id): void
    {
        $this->id = $id;
    }

    /** 获取环境作用域 */
    public function getEnv(): ConfigEnv
    {
        return $this->env;
    }

    /** 获取分组 */
    public function getGroup(): string
    {
        return $this->group;
    }

    /** 获取键名 */
    public function getKey(): string
    {
        return $this->key;
    }

    /** 获取明文原始值 */
    public function getValue(): string
    {
        return $this->value;
    }

    /** 设置明文值 */
    public function setValue(string $value): void
    {
        $this->value = $value;
    }

    /** 是否敏感配置（敏感项持久化时加密） */
    public function isSecret(): bool
    {
        return $this->isSecret;
    }

    /** 设置是否敏感 */
    public function setIsSecret(bool $isSecret): void
    {
        $this->isSecret = $isSecret;
    }

    /** 获取值类型 */
    public function getType(): ConfigType
    {
        return $this->type;
    }

    /** 设置值类型 */
    public function setType(ConfigType $type): void
    {
        $this->type = $type;
    }

    /** 获取描述 */
    public function getDescription(): string
    {
        return $this->description;
    }

    /** 设置描述 */
    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    /**
     * 按 type 转型后的值。
     */
    public function getTypedValue(): mixed
    {
        return $this->type->cast($this->value);
    }

    /**
     * 复合业务键：env.group.key（用于缓存键、日志、比较）。
     */
    public function businessKey(): string
    {
        return $this->env->value.'.'.$this->group.'.'.$this->key;
    }

    /** 获取创建时间 */
    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** 设置创建时间 */
    public function setCreatedAt(DateTimeImmutable $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    /** 获取更新时间 */
    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /** 设置更新时间 */
    public function setUpdatedAt(DateTimeImmutable $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }
}
