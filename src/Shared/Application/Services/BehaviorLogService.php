<?php

declare(strict_types=1);

namespace Shared\Application\Services;

use DateTimeInterface;
use Psr\Log\LoggerInterface;
use Shared\Application\Commands\RecordBehaviorLogCommand;
use Shared\Application\Queries\BehaviorLogQuery;
use Shared\Domain\BehaviorLogs\BehaviorLog;
use Shared\Domain\Repositories\BehaviorLogRepositoryInterface;
use Throwable;

readonly class BehaviorLogService
{
    public function __construct(
        private BehaviorLogRepositoryInterface $behaviorLogRepository,
        private LoggerInterface $logger
    ) {}

    public function record(RecordBehaviorLogCommand $command): BehaviorLog
    {
        $behaviorLog = new BehaviorLog(
            actionName: mb_substr($command->actionName, 0, 100),
            actionLabel: mb_substr($command->actionLabel, 0, 100),
            userId: $command->userId,
            userName: mb_substr($command->userName, 0, 100),
            path: mb_substr($command->path, 0, 255),
            method: mb_substr(strtoupper($command->method), 0, 20),
            statusCode: $command->statusCode,
            requestId: mb_substr($command->requestId, 0, 64),
            data: $command->data,
            ip: $command->ip ?? '',
            userAgent: mb_substr($command->userAgent, 0, 360)
        );

        return $this->behaviorLogRepository->save($behaviorLog);
    }

    public function recordQuietly(RecordBehaviorLogCommand $command): ?BehaviorLog
    {
        try {
            return $this->record($command);
        } catch (Throwable $e) {
            $this->logger->error('行为日志写入失败', [
                'exception' => $e,
                'action_name' => $command->actionName,
                'user_id' => $command->userId,
            ]);

            return null;
        }
    }

    public function findById(int $id): ?BehaviorLog
    {
        return $this->behaviorLogRepository->findById($id);
    }

    public function pruneBefore(DateTimeInterface $before): int
    {
        return $this->behaviorLogRepository->deleteCreatedBefore($before);
    }

    /**
     * @return array{data: BehaviorLog[], total: int}
     */
    public function paginate(BehaviorLogQuery $query): array
    {
        return $this->behaviorLogRepository->paginate($query->filters(), $query->page, $query->perPage);
    }
}
