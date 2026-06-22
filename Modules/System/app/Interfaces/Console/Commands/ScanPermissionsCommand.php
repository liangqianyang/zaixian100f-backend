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

    /** 执行权限扫描：遍历控制器目录，同步权限定义并输出新增/更新明细。 */
    public function handle(): int
    {
        $paths = $this->option('path') ? [$this->option('path')] : $this->discoverModuleControllerPaths();

        $this->info('开始扫描权限注解...');

        $totalCreated = 0;
        $totalUpdated = 0;

        foreach ($paths as $path) {
            $this->info("扫描目录: {$path}");

            $result = $this->permissionScanService->syncFromPath($path);

            if (! $result['exists']) {
                $this->warn("  目录不存在，跳过: {$path}");

                continue;
            }

            foreach ($result['items'] as $item) {
                $label = $item['action'] === 'created' ? '新增' : '更新';
                $this->line("  [{$label}] {$item['code']} - {$item['name']}");
            }

            $totalCreated += $result['created'];
            $totalUpdated += $result['updated'];
        }

        $this->info("扫描完成: 新增 {$totalCreated} 个, 更新 {$totalUpdated} 个");

        return CommandAlias::SUCCESS;
    }

    /**
     * 发现所有启用模块的控制器目录。
     *
     * @return string[]
     */
    private function discoverModuleControllerPaths(): array
    {
        $statusesPath = base_path('modules_statuses.json');
        $paths = [];

        if (file_exists($statusesPath)) {
            $statuses = json_decode((string) file_get_contents($statusesPath), true) ?: [];

            foreach ($statuses as $name => $enabled) {
                if ($enabled) {
                    $paths[] = base_path("Modules/{$name}/app/Interfaces/Controllers");
                }
            }
        }

        // 兜底：状态文件无效时，扫描所有 Modules/*/app/Interfaces/Controllers
        if (empty($paths)) {
            foreach (glob(base_path('Modules/*/app/Interfaces/Controllers'), GLOB_ONLYDIR) ?: [] as $dir) {
                $paths[] = $dir;
            }
        }

        return $paths;
    }
}
