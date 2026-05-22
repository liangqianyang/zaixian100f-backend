<?php

declare(strict_types=1);

namespace Shared\Infrastructure\Persistence\Eloquent\Repositories;

use DateTimeImmutable;
use DateTimeInterface;
use Shared\Domain\OperationLogs\BusinessDomain;
use Shared\Domain\OperationLogs\OperationAction;
use Shared\Domain\OperationLogs\OperationLog;
use Shared\Domain\Repositories\OperationLogRepositoryInterface;
use Shared\Infrastructure\Persistence\Eloquent\Models\OperationLogModel;

class OperationLogRepository implements OperationLogRepositoryInterface
{
    public function save(OperationLog $operationLog): OperationLog
    {
        $model = OperationLogModel::create([
            'business_domain' => $operationLog->getBusinessDomain()->value,
            'business_type' => $operationLog->getBusinessType(),
            'business_id' => $operationLog->getBusinessId(),
            'action' => $operationLog->getAction()->value,
            'description' => $operationLog->getDescription(),
            'operator_id' => $operationLog->getOperatorId(),
            'operator_name' => $operationLog->getOperatorName(),
            'target_type' => $operationLog->getTargetType(),
            'target_id' => $operationLog->getTargetId(),
            'before_values' => $operationLog->getBeforeValues(),
            'after_values' => $operationLog->getAfterValues(),
            'changed_values' => $operationLog->getChangedValues(),
            'ip' => $operationLog->getIp(),
            'user_agent' => $operationLog->getUserAgent(),
            'request_id' => $operationLog->getRequestId(),
        ]);

        return $this->toEntity($model);
    }

    public function findById(int $id): ?OperationLog
    {
        $model = OperationLogModel::find($id);

        return $model === null ? null : $this->toEntity($model);
    }

    public function deleteCreatedBefore(DateTimeInterface $before): int
    {
        return OperationLogModel::where('created_at', '<', $before)->delete();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{data: OperationLog[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $query = OperationLogModel::query();

        foreach (['business_domain', 'business_type', 'business_id', 'action', 'operator_id', 'target_type', 'target_id'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (isset($filters['keyword'])) {
            $keyword = $filters['keyword'];
            $query->where(function ($query) use ($keyword): void {
                $query->where('description', 'like', "%{$keyword}%")
                    ->orWhere('operator_name', 'like', "%{$keyword}%");
            });
        }

        if (isset($filters['start_time'])) {
            $query->where('created_at', '>=', $filters['start_time']);
        }

        if (isset($filters['end_time'])) {
            $query->where('created_at', '<=', $filters['end_time']);
        }

        $total = $query->count();
        $models = $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        return [
            'data' => $models->map(fn (OperationLogModel $model): OperationLog => $this->toEntity($model))->all(),
            'total' => $total,
        ];
    }

    private function toEntity(OperationLogModel $model): OperationLog
    {
        $operationLog = new OperationLog(
            BusinessDomain::from($model->business_domain),
            $model->business_type,
            OperationAction::from($model->action),
            $model->description,
            $model->business_id,
            $model->operator_id,
            $model->operator_name ?? '',
            $model->target_type,
            $model->target_id,
            $model->before_values ?? [],
            $model->after_values ?? [],
            $model->changed_values ?? [],
            $model->ip,
            $model->user_agent,
            $model->request_id
        );

        $operationLog->setId($model->id);

        if ($model->created_at !== null) {
            $operationLog->setCreatedAt(new DateTimeImmutable($model->created_at->toDateTimeString()));
        }

        return $operationLog;
    }
}
