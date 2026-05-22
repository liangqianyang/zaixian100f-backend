<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Console\Commands;

use Illuminate\Console\Command;
use Modules\System\Application\Services\PermissionScanService;
use Symfony\Component\Console\Command\Command as CommandAlias;

/**
 * 扫描权限注解并同步到数据库
 */
class ScanPermissionsCommand extends Command
{
    protected $signature = 'permission:scan {--path= : 控制器目录路径}';

    protected $description = '扫描控制器权限注解并同步到数据库';

    public function __construct(
        private readonly PermissionScanService $permissionScanService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $path = $this->option('path') ?: base_path('Modules/System/app/Interfaces/Controllers');

        $this->info('开始扫描权限注解...');
        $this->info("扫描目录: {$path}");

        $result = $this->permissionScanService->syncFromPath($path);

        if (! $result['exists']) {
            $this->error("目录不存在: {$path}");

            return CommandAlias::SUCCESS;
        }

        $this->info('找到 '.$result['total'].' 个权限');

        foreach ($result['items'] as $item) {
            $label = $item['action'] === 'created' ? '新增' : '更新';
            $this->line("  [{$label}] {$item['code']} - {$item['name']}");
        }

        $this->info("扫描完成: 新增 {$result['created']} 个, 更新 {$result['updated']} 个");

        return CommandAlias::SUCCESS;
    }
}
