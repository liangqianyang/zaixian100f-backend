<?php

declare(strict_types=1);

namespace Modules\System\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\System\Tests\Feature\Concerns\AuthenticatesAdminUser;
use Shared\Application\Commands\RecordBehaviorLogCommand;
use Shared\Application\Services\BehaviorLogService;
use Shared\Domain\BehaviorLogs\BehaviorType;
use Tests\TestCase;

class BehaviorLogControllerTest extends TestCase
{
    use AuthenticatesAdminUser;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setupAuthenticatedUser([
            [
                'name' => '行为日志列表',
                'code' => 'system:behavior_log:list',
                'path' => '/api/admin/behavior-logs',
                'method' => 'GET',
                'status' => 1,
            ],
            [
                'name' => '行为日志详情',
                'code' => 'system:behavior_log:show',
                'path' => '/api/admin/behavior-logs/{behavior_log}',
                'method' => 'GET',
                'status' => 1,
            ],
            [
                'name' => '操作日志列表',
                'code' => 'system:operation_log:list',
                'path' => '/api/admin/operation-logs',
                'method' => 'GET',
                'status' => 1,
            ],
        ]);
    }

    public function test_records_behavior_log_automatically_for_protected_api(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/admin/operation-logs');

        $response->assertStatus(200)
            ->assertJson([
                'code' => 0,
            ]);

        $this->assertDatabaseHas('behavior_logs', [
            'action_name' => 'system:operation_log:list',
            'action_label' => '操作日志列表',
            'user_id' => $this->adminUser->id,
            'path' => '/api/admin/operation-logs',
            'method' => 'GET',
            'status_code' => 200,
        ]);
    }

    public function test_can_list_behavior_logs(): void
    {
        $this->app->make(BehaviorLogService::class)->record(new RecordBehaviorLogCommand(
            actionName: BehaviorType::API_ACCESS->value,
            actionLabel: '访问接口',
            userId: $this->adminUser->id,
            userName: '管理员',
            path: '/api/admin/test',
            method: 'GET'
        ));

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/admin/behavior-logs?action_name='.BehaviorType::API_ACCESS->value.'&path=/api/admin/test');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'code',
                'message',
                'data' => [
                    'list',
                    'total',
                    'page',
                    'per_page',
                ],
            ]);
    }
}
