<?php

declare(strict_types=1);

namespace Shared\Application\Services;

use DateTimeInterface;
use Psr\Log\LoggerInterface;
use Shared\Application\Commands\RecordOperationLogCommand;
use Shared\Application\DTOs\RequestActorInfo;
use Shared\Application\Queries\OperationLogQuery;
use Shared\Domain\OperationLogs\OperationAction;
use Shared\Domain\OperationLogs\OperationLog;
use Shared\Domain\OperationLogs\OperationLogSubjectInterface;
use Shared\Domain\Repositories\OperationLogRepositoryInterface;
use Throwable;

readonly class OperationLogService
{
    public function __construct(
        private OperationLogRepositoryInterface $operationLogRepository,
        private LoggerInterface $logger
    ) {}

    public function record(RecordOperationLogCommand $command): OperationLog
    {
        $changedValues = $command->changedValues ?? $this->diffValues($command->beforeValues, $command->afterValues);

        $operationLog = new OperationLog(
            $command->businessDomain,
            $command->businessType,
            $command->action,
            $command->description,
            $command->businessId,
            $command->operatorId,
            $command->operatorName,
            $command->targetType,
            $command->targetId,
            $command->beforeValues,
            $command->afterValues,
            $changedValues,
            $command->ip,
            $command->userAgent,
            $command->requestId
        );

        return $this->operationLogRepository->save($operationLog);
    }

    public function recordQuietly(RecordOperationLogCommand $command): ?OperationLog
    {
        try {
            return $this->record($command);
        } catch (Throwable $e) {
            $this->logger->error('操作日志写入失败', [
                'exception' => $e,
                'business_domain' => $command->businessDomain->value,
                'business_type' => $command->businessType,
                'business_id' => $command->businessId,
                'action' => $command->action->value,
            ]);

            return null;
        }
    }

    public function recordSubjectChange(
        OperationAction $action,
        ?OperationLogSubjectInterface $before,
        ?OperationLogSubjectInterface $after,
        RequestActorInfo $requestInfo
    ): ?OperationLog {
        $target = $after ?? $before;
        if ($target === null) {
            return null;
        }

        return $this->recordQuietly(new RecordOperationLogCommand(
            businessDomain: $target->operationLogBusinessDomain(),
            businessType: $target->operationLogBusinessType(),
            action: $action,
            description: $action->label().$target->operationLogTargetLabel().": {$target->operationLogTargetName()}",
            businessId: $target->operationLogTargetId(),
            operatorId: $requestInfo->operatorId,
            operatorName: $requestInfo->operatorName,
            targetType: $target->operationLogTargetType(),
            targetId: $target->operationLogTargetId(),
            beforeValues: $before === null ? [] : $before->operationLogValues(),
            afterValues: $after === null ? [] : $after->operationLogValues(),
            ip: $requestInfo->ip,
            userAgent: $requestInfo->userAgent,
            requestId: $requestInfo->requestId
        ));
    }

    public function findById(int $id): ?OperationLog
    {
        return $this->operationLogRepository->findById($id);
    }

    public function pruneBefore(DateTimeInterface $before): int
    {
        return $this->operationLogRepository->deleteCreatedBefore($before);
    }

    /**
     * @return array{data: OperationLog[], total: int}
     */
    public function paginate(OperationLogQuery $query): array
    {
        return $this->operationLogRepository->paginate($query->filters(), $query->page, $query->perPage);
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{before: mixed, after: mixed}>
     */
    public function diffValues(array $before, array $after): array
    {
        $changes = [];

        foreach ($after as $field => $afterValue) {
            $beforeValue = $before[$field] ?? null;

            if ($this->normalizeValue($beforeValue) === $this->normalizeValue($afterValue)) {
                continue;
            }

            $changes[$field] = [
                'before' => $beforeValue,
                'after' => $afterValue,
            ];
        }

        return $changes;
    }

    private function normalizeValue(mixed $value): string
    {
        if (is_array($value)) {
            ksort($value);
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
