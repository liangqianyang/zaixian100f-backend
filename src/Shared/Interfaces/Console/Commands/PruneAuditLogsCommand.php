<?php

declare(strict_types=1);

namespace Shared\Interfaces\Console\Commands;

use DateTimeImmutable;
use Illuminate\Console\Command;
use Shared\Application\Services\BehaviorLogService;
use Shared\Application\Services\OperationLogService;

class PruneAuditLogsCommand extends Command
{
    protected $signature = 'audit:logs:prune
        {--days=180 : 保留最近多少天的日志}
        {--type=all : 清理类型: all, operation, behavior}';

    protected $description = '清理超过保留期的审计日志';

    public function __construct(
        private readonly OperationLogService $operationLogService,
        private readonly BehaviorLogService $behaviorLogService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $days = (int) $this->option('days');
        if ($days <= 0) {
            $this->error('days 必须大于 0');

            return self::FAILURE;
        }

        $type = (string) $this->option('type');
        if (! in_array($type, ['all', 'operation', 'behavior'], true)) {
            $this->error('type 只能是 all、operation 或 behavior');

            return self::FAILURE;
        }

        $before = new DateTimeImmutable("-{$days} days");
        $operationDeleted = 0;
        $behaviorDeleted = 0;

        if ($type === 'all' || $type === 'operation') {
            $operationDeleted = $this->operationLogService->pruneBefore($before);
        }

        if ($type === 'all' || $type === 'behavior') {
            $behaviorDeleted = $this->behaviorLogService->pruneBefore($before);
        }

        $this->info(sprintf(
            '审计日志清理完成，保留最近 %d 天。操作日志删除 %d 条，行为日志删除 %d 条。',
            $days,
            $operationDeleted,
            $behaviorDeleted
        ));

        return self::SUCCESS;
    }
}
