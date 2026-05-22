<?php

declare(strict_types=1);

namespace Tests\Unit\Shared\Application\Services;

use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Modules\System\Domain\Entities\AdminUser;
use Modules\System\Domain\Entities\Role;
use Modules\System\Domain\ValueObjects\Password;
use Modules\System\Domain\ValueObjects\RoleId;
use Modules\System\Domain\ValueObjects\UserId;
use Modules\System\Tests\Support\FakePasswordHasher;
use Shared\Application\Commands\RecordOperationLogCommand;
use Shared\Application\DTOs\RequestActorInfo;
use Shared\Application\Queries\OperationLogQuery;
use Shared\Application\Services\OperationLogService;
use Shared\Domain\OperationLogs\BusinessDomain;
use Shared\Domain\OperationLogs\OperationAction;
use Shared\Infrastructure\Persistence\Eloquent\Models\OperationLogModel;
use Shared\Interfaces\Resources\OperationLogResource;
use Tests\TestCase;

class OperationLogServiceTest extends TestCase
{
    use RefreshDatabase;

    private OperationLogService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(OperationLogService::class);
    }

    public function test_diff_values_only_keeps_changed_fields(): void
    {
        $changes = $this->service->diffValues(
            ['name' => '旧课程', 'status' => 1],
            ['name' => '新课程', 'status' => 1]
        );

        $this->assertEquals([
            'name' => [
                'before' => '旧课程',
                'after' => '新课程',
            ],
        ], $changes);
    }

    public function test_record_operation_log(): void
    {
        $operationLog = $this->service->record(new RecordOperationLogCommand(
            businessDomain: BusinessDomain::COURSE,
            businessType: 'course',
            action: OperationAction::UPDATE,
            description: '更新课程: 数学',
            businessId: '10',
            operatorId: 1,
            operatorName: '管理员',
            targetType: 'course',
            targetId: '10',
            beforeValues: ['name' => '旧数学'],
            afterValues: ['name' => '新数学'],
            ip: '127.0.0.1'
        ));

        $this->assertNotNull($operationLog->getId());
        $this->assertDatabaseHas('operation_logs', [
            'business_domain' => BusinessDomain::COURSE->value,
            'business_type' => 'course',
            'business_id' => '10',
            'action' => OperationAction::UPDATE->value,
            'operator_name' => '管理员',
        ]);

        $model = OperationLogModel::firstOrFail();
        $this->assertEquals([
            'name' => [
                'before' => '旧数学',
                'after' => '新数学',
            ],
        ], $model->changed_values);
    }

    public function test_operation_logs_table_uses_created_at_as_log_time(): void
    {
        $this->assertFalse(Schema::hasColumn('operation_logs', 'occurred_at'));
        $this->assertTrue(Schema::hasColumn('operation_logs', 'created_at'));
    }

    public function test_can_record_subject_change_for_admin_user(): void
    {
        $user = new AdminUser(
            username: 'admin',
            password: Password::fromPlainText('password123', new FakePasswordHasher),
            realname: '管理员'
        );
        $user->setId(new UserId(10));
        $user->setRoleIds([1, 2]);

        $this->service->recordSubjectChange(
            OperationAction::CREATE,
            null,
            $user,
            new RequestActorInfo(
                operatorId: 1,
                operatorName: '超级管理员',
                ip: '127.0.0.1',
                userAgent: 'PHPUnit',
                requestId: 'request-1'
            )
        );

        $model = OperationLogModel::firstOrFail();

        $this->assertSame('system', $model->business_domain);
        $this->assertSame('admin_user', $model->business_type);
        $this->assertSame('create', $model->action);
        $this->assertSame('创建后台用户: admin', $model->description);
        $this->assertSame('10', $model->business_id);
        $this->assertSame('admin_user', $model->target_type);
        $this->assertSame('10', $model->target_id);
        $this->assertSame('超级管理员', $model->operator_name);
        $this->assertSame('127.0.0.1', $model->ip);
        $this->assertSame('PHPUnit', $model->user_agent);
        $this->assertSame('request-1', $model->request_id);
        $this->assertSame('admin', $model->after_values['username']);
        $this->assertSame([1, 2], $model->after_values['role_ids']);
    }

    public function test_can_record_subject_change_for_role_update(): void
    {
        $before = new Role('旧角色', '旧描述', 1);
        $before->setId(new RoleId(20));
        $before->setPermissionIds([1]);

        $after = new Role('新角色', '新描述', 2);
        $after->setId(new RoleId(20));
        $after->setPermissionIds([1, 2]);

        $this->service->recordSubjectChange(
            OperationAction::UPDATE,
            $before,
            $after,
            new RequestActorInfo(operatorId: 1, operatorName: '超级管理员')
        );

        $model = OperationLogModel::firstOrFail();

        $this->assertSame('role', $model->business_type);
        $this->assertSame('更新角色: 新角色', $model->description);
        $this->assertSame('旧角色', $model->before_values['name']);
        $this->assertSame('新角色', $model->after_values['name']);
        $this->assertEquals([
            'before' => '旧角色',
            'after' => '新角色',
        ], $model->changed_values['name']);
    }

    public function test_operation_log_resource_returns_type_labels(): void
    {
        $operationLog = $this->service->record(new RecordOperationLogCommand(
            businessDomain: BusinessDomain::SYSTEM,
            businessType: 'admin_user',
            action: OperationAction::UPDATE,
            description: '更新后台用户',
            targetType: 'role',
        ));

        $data = (new OperationLogResource($operationLog))->toArray(request());

        $this->assertSame('admin_user', $data['business_type']);
        $this->assertSame('用户管理', $data['business_type_label']);
        $this->assertSame('role', $data['target_type']);
        $this->assertSame('角色管理', $data['target_type_label']);
    }

    public function test_paginate_can_filter_by_business_domain(): void
    {
        $this->service->record(new RecordOperationLogCommand(
            businessDomain: BusinessDomain::COURSE,
            businessType: 'course',
            action: OperationAction::CREATE,
            description: '创建课程',
        ));
        $this->service->record(new RecordOperationLogCommand(
            businessDomain: BusinessDomain::EXAM,
            businessType: 'exam',
            action: OperationAction::CREATE,
            description: '创建考试',
        ));

        $result = $this->service->paginate(new OperationLogQuery(
            businessDomain: BusinessDomain::COURSE
        ));

        $this->assertEquals(1, $result['total']);
        $this->assertEquals(BusinessDomain::COURSE, $result['data'][0]->getBusinessDomain());
    }

    public function test_can_prune_operation_logs_before_retention_boundary(): void
    {
        $this->service->record(new RecordOperationLogCommand(
            businessDomain: BusinessDomain::SYSTEM,
            businessType: 'role',
            action: OperationAction::UPDATE,
            description: '旧操作日志'
        ));
        $oldLog = OperationLogModel::firstOrFail();
        $oldLog->forceFill([
            'created_at' => new DateTimeImmutable('-200 days'),
            'updated_at' => new DateTimeImmutable('-200 days'),
        ])->save();

        $this->service->record(new RecordOperationLogCommand(
            businessDomain: BusinessDomain::SYSTEM,
            businessType: 'role',
            action: OperationAction::UPDATE,
            description: '新操作日志'
        ));
        $newLog = OperationLogModel::orderByDesc('id')->firstOrFail();

        $deleted = $this->service->pruneBefore(new DateTimeImmutable('-180 days'));

        $this->assertSame(1, $deleted);
        $this->assertDatabaseMissing('operation_logs', ['id' => $oldLog->id]);
        $this->assertDatabaseHas('operation_logs', ['id' => $newLog->id]);
    }
}
