<?php

declare(strict_types=1);

namespace Shared\Application\Transactions;

interface TransactionManagerInterface
{
    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function run(callable $callback): mixed;

    /**
     * 注册事务提交后的副作用。
     *
     * 如果当前不在事务中，实现应立即执行回调。
     *
     * @param  callable(): void  $callback
     */
    public function afterCommit(callable $callback): void;
}
