<?php

declare(strict_types=1);

namespace Shared\Domain\OperationLogs;

use DateTimeImmutable;

/**
 * 操作日志实体。
 */
class OperationLog
{
    private ?int $id = null;

    private ?DateTimeImmutable $createdAt = null;

    /**
     * @param  array<string, mixed>  $beforeValues
     * @param  array<string, mixed>  $afterValues
     * @param  array<string, array{before: mixed, after: mixed}>  $changedValues
     */
    public function __construct(
        private readonly BusinessDomain $businessDomain,
        private readonly string $businessType,
        private readonly OperationAction $action,
        private readonly string $description,
        private readonly ?string $businessId = null,
        private readonly ?int $operatorId = null,
        private readonly string $operatorName = '',
        private readonly ?string $targetType = null,
        private readonly ?string $targetId = null,
        private readonly array $beforeValues = [],
        private readonly array $afterValues = [],
        private readonly array $changedValues = [],
        private readonly ?string $ip = null,
        private readonly ?string $userAgent = null,
        private readonly ?string $requestId = null
    ) {}

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getBusinessDomain(): BusinessDomain
    {
        return $this->businessDomain;
    }

    public function getBusinessType(): string
    {
        return $this->businessType;
    }

    public function getBusinessId(): ?string
    {
        return $this->businessId;
    }

    public function getAction(): OperationAction
    {
        return $this->action;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getOperatorId(): ?int
    {
        return $this->operatorId;
    }

    public function getOperatorName(): string
    {
        return $this->operatorName;
    }

    public function getTargetType(): ?string
    {
        return $this->targetType;
    }

    public function getTargetId(): ?string
    {
        return $this->targetId;
    }

    /**
     * @return array<string, mixed>
     */
    public function getBeforeValues(): array
    {
        return $this->beforeValues;
    }

    /**
     * @return array<string, mixed>
     */
    public function getAfterValues(): array
    {
        return $this->afterValues;
    }

    /**
     * @return array<string, array{before: mixed, after: mixed}>
     */
    public function getChangedValues(): array
    {
        return $this->changedValues;
    }

    public function getIp(): ?string
    {
        return $this->ip;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function getRequestId(): ?string
    {
        return $this->requestId;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTimeImmutable $createdAt): void
    {
        $this->createdAt = $createdAt;
    }
}
