<?php

declare(strict_types=1);

namespace Shared\Application\Queries;

readonly class BehaviorLogQuery
{
    public function __construct(
        public ?string $actionName = null,
        public ?int $userId = null,
        public ?string $path = null,
        public ?string $method = null,
        public ?int $statusCode = null,
        public ?string $keyword = null,
        public ?string $startTime = null,
        public ?string $endTime = null,
        public int $page = 1,
        public int $perPage = 15
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return array_filter([
            'action_name' => $this->actionName,
            'user_id' => $this->userId,
            'path' => $this->path,
            'method' => $this->method,
            'status_code' => $this->statusCode,
            'keyword' => $this->keyword,
            'start_time' => $this->startTime,
            'end_time' => $this->endTime,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
