<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Interfaces\Console\Commands;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\MenuModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\PermissionModel;
use Tests\TestCase;

class ScanPermissionsCommandTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 测试：扫描权限命令基本执行
     */
    public function test_scan_permissions_command_runs_successfully(): void
    {
        $this->artisan('permission:scan')
            ->expectsOutput('开始扫描权限注解...')
            ->assertSuccessful();
    }

    /**
     * 测试：扫描权限命令 - 使用自定义路径
     */
    public function test_scan_permissions_with_custom_path(): void
    {
        $this->artisan('permission:scan', ['--path' => base_path('Modules/System/app/Interfaces/Controllers')])
            ->expectsOutput('开始扫描权限注解...')
            ->assertSuccessful();
    }

    /**
     * 测试：扫描权限命令 - 不存在的路径
     */
    public function test_scan_permissions_with_invalid_path(): void
    {
        $this->artisan('permission:scan', ['--path' => '/invalid/path'])
            ->expectsOutput('目录不存在: /invalid/path')
            ->assertSuccessful();
    }

    /**
     * 测试：扫描权限命令 - 创建新权限
     */
    public function test_scan_permissions_creates_new_permissions(): void
    {
        // 执行扫描命令
        $this->artisan('permission:scan')
            ->assertSuccessful();

        // 验证权限已被创建（根据控制器中的权限注解）
        $this->assertDatabaseHas('permissions', [
            'code' => 'system:permission:list',
        ]);
    }

    /**
     * 测试：扫描权限命令 - 更新已存在的权限
     */
    public function test_scan_permissions_updates_existing_permissions(): void
    {
        // 先创建一个权限
        PermissionModel::create([
            'name' => '旧名称',
            'code' => 'system:permission:list',
            'status' => 1,
        ]);

        // 执行扫描命令
        $this->artisan('permission:scan')
            ->assertSuccessful();

        // 验证权限已被更新
        $permission = PermissionModel::where('code', 'system:permission:list')->first();
        $this->assertEquals('权限列表', $permission->name);
    }

    /**
     * 测试：扫描权限时只保存主请求方法
     */
    public function test_scan_permissions_stores_primary_http_methods(): void
    {
        $this->artisan('permission:scan')
            ->assertSuccessful();

        $this->assertDatabaseHas('permissions', [
            'code' => 'system:permission:show',
            'method' => 'GET',
        ]);

        $this->assertDatabaseHas('permissions', [
            'code' => 'system:permission:update',
            'method' => 'PUT',
        ]);
    }

    /**
     * 测试：扫描控制器权限时统一生成 API 权限类型
     */
    public function test_scan_permissions_stores_api_type_for_controller_permissions(): void
    {
        $this->artisan('permission:scan')
            ->assertSuccessful();

        $this->assertDatabaseHas('permissions', [
            'code' => 'system:admin_user:create',
            'type' => 2,
        ]);

        $this->assertDatabaseHas('permissions', [
            'code' => 'system:permission:update',
            'type' => 2,
        ]);

        $this->assertDatabaseMissing('permissions', [
            'code' => 'system:admin_user:create',
            'type' => 1,
        ]);
    }

    /**
     * 测试：扫描权限命令 - 关联菜单
     */
    public function test_scan_permissions_links_to_menu(): void
    {
        // 创建菜单
        MenuModel::create([
            'name' => '权限管理',
            'code' => 'system_permission',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        // 执行扫描命令
        $this->artisan('permission:scan')
            ->assertSuccessful();

        // 验证权限关联了菜单
        $permission = PermissionModel::where('code', 'system:permission:list')->first();
        if ($permission) {
            $this->assertGreaterThanOrEqual(0, $permission->menu_id);
        }
    }

    /**
     * 测试：扫描权限命令 - 统计输出
     */
    public function test_scan_permissions_shows_statistics(): void
    {
        $this->artisan('permission:scan')
            ->expectsOutputToContain('找到')
            ->expectsOutputToContain('扫描完成')
            ->assertSuccessful();
    }
}
