<?php

declare(strict_types=1);

namespace Tests\Unit\Shared\Interfaces\Console\Commands;

use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Shared\Application\Commands\RecordBehaviorLogCommand;
use Shared\Application\Commands\RecordOperationLogCommand;
use Shared\Application\Services\BehaviorLogService;
use Shared\Application\Services\OperationLogService;
use Shared\Domain\BehaviorLogs\BehaviorType;
use Shared\Domain\OperationLogs\BusinessDomain;
use Shared\Domain\OperationLogs\OperationAction;
use Shared\Infrastructure\Persistence\Eloquent\Models\BehaviorLogModel;
use Shared\Infrastructure\Persistence\Eloquent\Models\OperationLogModel;
use Tests\TestCase;

class PruneAuditLogsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_prune_operation_and_behavior_logs(): void
    {
        $this->createOperationLog('旧操作日志', true);
        $operationLog = $this->createOperationLog('新操作日志', false);
        $this->createBehaviorLog('旧行为日志', true);
        $behaviorLog = $this->createBehaviorLog('新行为日志', false);

        $this->artisan('audit:logs:prune', ['--days' => 180])
            ->expectsOutput('审计日志清理完成，保留最近 180 天。操作日志删除 1 条，行为日志删除 1 条。')
            ->assertSuccessful();

        $this->assertDatabaseHas('operation_logs', ['id' => $operationLog->id]);
        $this->assertDatabaseHas('behavior_logs', ['id' => $behaviorLog->id]);
        $this->assertSame(1, OperationLogModel::count());
        $this->assertSame(1, BehaviorLogModel::count());
    }

    public function test_requires_valid_days(): void
    {
        $this->artisan('audit:logs:prune', ['--days' => 0])
            ->expectsOutput('days 必须大于 0')
            ->assertFailed();
    }

    public function test_requires_valid_type(): void
    {
        $this->artisan('audit:logs:prune', ['--type' => 'unknown'])
            ->expectsOutput('type 只能是 all、operation 或 behavior')
            ->assertFailed();
    }

    private function createOperationLog(string $description, bool $old): OperationLogModel
    {
        $this->app->make(OperationLogService::class)->record(new RecordOperationLogCommand(
            businessDomain: BusinessDomain::SYSTEM,
            businessType: 'role',
            action: OperationAction::UPDATE,
            description: $description
        ));

        $model = OperationLogModel::orderByDesc('id')->firstOrFail();
        if ($old) {
            $model->forceFill([
                'created_at' => new DateTimeImmutable('-200 days'),
                'updated_at' => new DateTimeImmutable('-200 days'),
            ])->save();
        }

        return $model;
    }

    private function createBehaviorLog(string $label, bool $old): BehaviorLogModel
    {
        $this->app->make(BehaviorLogService::class)->record(new RecordBehaviorLogCommand(
            actionName: BehaviorType::API_ACCESS->value,
            actionLabel: $label
        ));

        $model = BehaviorLogModel::orderByDesc('id')->firstOrFail();
        if ($old) {
            $model->forceFill([
                'created_at' => new DateTimeImmutable('-200 days'),
                'updated_at' => new DateTimeImmutable('-200 days'),
            ])->save();
        }

        return $model;
    }
}
