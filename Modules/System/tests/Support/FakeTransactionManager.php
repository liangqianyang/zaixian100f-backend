<?php

declare(strict_types=1);

namespace Modules\System\Tests\Support;

use Shared\Application\Transactions\TransactionManagerInterface;

class FakeTransactionManager implements TransactionManagerInterface
{
    public function run(callable $callback): mixed
    {
        return $callback();
    }

    public function afterCommit(callable $callback): void
    {
        $callback();
    }
}
