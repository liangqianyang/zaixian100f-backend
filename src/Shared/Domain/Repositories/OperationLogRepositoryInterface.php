<?php

declare(strict_types=1);

namespace Shared\Domain\Repositories;

use DateTimeInterface;
use Shared\Domain\OperationLogs\OperationLog;

interface OperationLogRepositoryInterface
{
    public function save(OperationLog $operationLog): OperationLog;

    public function findById(int $id): ?OperationLog;

    public function deleteCreatedBefore(DateTimeInterface $before): int;

    /**
     * @param  array<string, mixed>  $filters
     * @return array{data: OperationLog[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array;
}
