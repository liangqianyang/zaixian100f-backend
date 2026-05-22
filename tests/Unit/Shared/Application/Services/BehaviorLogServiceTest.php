<?php

declare(strict_types=1);

namespace Tests\Unit\Shared\Application\Services;

use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Shared\Application\Commands\RecordBehaviorLogCommand;
use Shared\Application\Queries\BehaviorLogQuery;
use Shared\Application\Services\BehaviorLogService;
use Shared\Domain\BehaviorLogs\BehaviorType;
use Shared\Infrastructure\Persistence\Eloquent\Models\BehaviorLogModel;
use Tests\TestCase;

class BehaviorLogServiceTest extends TestCase
{
    use RefreshDatabase;

    private BehaviorLogService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(BehaviorLogService::class);
    }

    public function test_can_record_behavior_log(): void
    {
        $behaviorLog = $this->service->record(new RecordBehaviorLogCommand(
            actionName: BehaviorType::API_ACCESS->value,
            actionLabel: '访问课程列表',
            userId: 1,
            userName: '管理员',
            path: '/api/admin/courses',
            method: 'get',
            statusCode: 200,
            requestId: 'req-001',
            data: ['course_id' => 100],
            ip: '127.0.0.1'
        ));

        $this->assertNotNull($behaviorLog->getId());

        $model = BehaviorLogModel::firstOrFail();
        $this->assertSame(BehaviorType::API_ACCESS->value, $model->action_name);
        $this->assertSame('访问课程列表', $model->action_label);
        $this->assertSame(1, $model->user_id);
        $this->assertSame('管理员', $model->user_name);
        $this->assertSame('/api/admin/courses', $model->path);
        $this->assertSame('GET', $model->method);
        $this->assertSame(200, $model->status_code);
        $this->assertSame('req-001', $model->request_id);
        $this->assertSame(['course_id' => 100], json_decode($model->data, true));
    }

    public function test_can_paginate_behavior_logs_by_action_name(): void
    {
        $this->service->record(new RecordBehaviorLogCommand(
            actionName: BehaviorType::BACKEND_LOGIN->value
        ));
        $this->service->record(new RecordBehaviorLogCommand(
            actionName: BehaviorType::API_ACCESS->value,
            path: '/api/admin/courses',
            method: 'GET'
        ));

        $result = $this->service->paginate(new BehaviorLogQuery(
            actionName: BehaviorType::API_ACCESS->value,
            path: '/api/admin/courses',
            method: 'GET'
        ));

        $this->assertSame(1, $result['total']);
        $this->assertSame(BehaviorType::API_ACCESS->value, $result['data'][0]->getActionName());
    }

    public function test_can_prune_behavior_logs_before_retention_boundary(): void
    {
        $this->service->record(new RecordBehaviorLogCommand(
            actionName: BehaviorType::BACKEND_LOGIN->value,
            actionLabel: '旧行为日志'
        ));
        $oldLog = BehaviorLogModel::firstOrFail();
        $oldLog->forceFill([
            'created_at' => new DateTimeImmutable('-200 days'),
            'updated_at' => new DateTimeImmutable('-200 days'),
        ])->save();

        $this->service->record(new RecordBehaviorLogCommand(
            actionName: BehaviorType::API_ACCESS->value,
            actionLabel: '新行为日志'
        ));
        $newLog = BehaviorLogModel::orderByDesc('id')->firstOrFail();

        $deleted = $this->service->pruneBefore(new DateTimeImmutable('-180 days'));

        $this->assertSame(1, $deleted);
        $this->assertDatabaseMissing('behavior_logs', ['id' => $oldLog->id]);
        $this->assertDatabaseHas('behavior_logs', ['id' => $newLog->id]);
    }
}
