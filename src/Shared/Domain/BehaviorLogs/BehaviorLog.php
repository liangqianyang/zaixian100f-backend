<?php

declare(strict_types=1);

namespace Shared\Domain\BehaviorLogs;

use DateTimeImmutable;

/**
 * 系统行为日志实体。
 */
class BehaviorLog
{
    private ?int $id = null;

    private ?DateTimeImmutable $createdAt = null;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        private readonly string $actionName,
        private readonly string $actionLabel = '',
        private readonly int $userId = 0,
        private readonly string $userName = '',
        private readonly string $path = '',
        private readonly string $method = '',
        private readonly int $statusCode = 0,
        private readonly string $requestId = '',
        private readonly array $data = [],
        private readonly string $ip = '',
        private readonly string $userAgent = ''
    ) {}

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getActionName(): string
    {
        return $this->actionName;
    }

    public function getActionLabel(): string
    {
        return $this->actionLabel;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getUserName(): string
    {
        return $this->userName;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getRequestId(): string
    {
        return $this->requestId;
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->data;
    }

    public function getIp(): string
    {
        return $this->ip;
    }

    public function getUserAgent(): string
    {
        return $this->userAgent;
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
