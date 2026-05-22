<?php

declare(strict_types=1);

namespace Shared\Infrastructure\Persistence\Eloquent\Repositories;

use DateTimeImmutable;
use DateTimeInterface;
use Shared\Domain\BehaviorLogs\BehaviorLog;
use Shared\Domain\Repositories\BehaviorLogRepositoryInterface;
use Shared\Infrastructure\Persistence\Eloquent\Models\BehaviorLogModel;

class BehaviorLogRepository implements BehaviorLogRepositoryInterface
{
    public function save(BehaviorLog $behaviorLog): BehaviorLog
    {
        $model = BehaviorLogModel::create([
            'action_name' => $behaviorLog->getActionName(),
            'action_label' => $behaviorLog->getActionLabel(),
            'user_id' => $behaviorLog->getUserId(),
            'user_name' => $behaviorLog->getUserName(),
            'path' => $behaviorLog->getPath(),
            'method' => $behaviorLog->getMethod(),
            'status_code' => $behaviorLog->getStatusCode(),
            'request_id' => $behaviorLog->getRequestId(),
            'data' => json_encode($behaviorLog->getData(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip' => $behaviorLog->getIp(),
            'user_agent' => $behaviorLog->getUserAgent(),
        ]);

        return $this->toEntity($model);
    }

    public function findById(int $id): ?BehaviorLog
    {
        $model = BehaviorLogModel::find($id);

        return $model === null ? null : $this->toEntity($model);
    }

    public function deleteCreatedBefore(DateTimeInterface $before): int
    {
        return BehaviorLogModel::where('created_at', '<', $before)->delete();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{data: BehaviorLog[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $query = BehaviorLogModel::query();

        foreach (['action_name', 'user_id', 'path', 'method', 'status_code'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (isset($filters['keyword'])) {
            $keyword = $filters['keyword'];
            $query->where(function ($query) use ($keyword): void {
                $query->where('action_name', 'like', "%{$keyword}%")
                    ->orWhere('action_label', 'like', "%{$keyword}%")
                    ->orWhere('user_name', 'like', "%{$keyword}%")
                    ->orWhere('path', 'like', "%{$keyword}%")
                    ->orWhere('data', 'like', "%{$keyword}%");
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
            'data' => $models->map(fn (BehaviorLogModel $model): BehaviorLog => $this->toEntity($model))->all(),
            'total' => $total,
        ];
    }

    private function toEntity(BehaviorLogModel $model): BehaviorLog
    {
        $behaviorLog = new BehaviorLog(
            $model->action_name,
            $model->action_label ?? '',
            $model->user_id ?? 0,
            $model->user_name ?? '',
            $model->path ?? '',
            $model->method ?? '',
            $model->status_code ?? 0,
            $model->request_id ?? '',
            $this->decodeData($model->data),
            $model->ip ?? '',
            $model->user_agent ?? ''
        );

        $behaviorLog->setId($model->id);

        if ($model->created_at !== null) {
            $behaviorLog->setCreatedAt(new DateTimeImmutable($model->created_at->toDateTimeString()));
        }

        return $behaviorLog;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeData(?string $data): array
    {
        if ($data === null || $data === '') {
            return [];
        }

        $decoded = json_decode($data, true);

        return is_array($decoded) ? $decoded : [];
    }
}
