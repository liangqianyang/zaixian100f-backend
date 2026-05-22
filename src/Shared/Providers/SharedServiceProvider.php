<?php

declare(strict_types=1);

namespace Shared\Providers;

use Illuminate\Support\ServiceProvider;
use Shared\Application\Transactions\TransactionManagerInterface;
use Shared\Domain\Repositories\BehaviorLogRepositoryInterface;
use Shared\Domain\Repositories\OperationLogRepositoryInterface;
use Shared\Infrastructure\Persistence\DatabaseTransactionManager;
use Shared\Infrastructure\Persistence\Eloquent\Repositories\BehaviorLogRepository;
use Shared\Infrastructure\Persistence\Eloquent\Repositories\OperationLogRepository;
use Shared\Interfaces\Console\Commands\PruneAuditLogsCommand;

class SharedServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                PruneAuditLogsCommand::class,
            ]);
        }
    }

    public function register(): void
    {
        $this->app->bind(TransactionManagerInterface::class, DatabaseTransactionManager::class);
        $this->app->bind(BehaviorLogRepositoryInterface::class, BehaviorLogRepository::class);
        $this->app->bind(OperationLogRepositoryInterface::class, OperationLogRepository::class);
    }
}
