<?php

declare(strict_types=1);

namespace Shared\Infrastructure\Persistence;

use Illuminate\Support\Facades\DB;
use Shared\Application\Transactions\TransactionManagerInterface;
use Throwable;

class DatabaseTransactionManager implements TransactionManagerInterface
{
    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     *
     * @throws Throwable
     */
    public function run(callable $callback): mixed
    {
        return DB::transaction($callback);
    }

    public function afterCommit(callable $callback): void
    {
        if (DB::transactionLevel() > 0) {
            DB::afterCommit($callback);

            return;
        }

        $callback();
    }
}
