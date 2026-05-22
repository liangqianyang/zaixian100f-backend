<?php

declare(strict_types=1);

namespace Shared\Domain\Repositories;

use DateTimeInterface;
use Shared\Domain\BehaviorLogs\BehaviorLog;

interface BehaviorLogRepositoryInterface
{
    public function save(BehaviorLog $behaviorLog): BehaviorLog;

    public function findById(int $id): ?BehaviorLog;

    public function deleteCreatedBefore(DateTimeInterface $before): int;

    /**
     * @param  array<string, mixed>  $filters
     * @return array{data: BehaviorLog[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array;
}
