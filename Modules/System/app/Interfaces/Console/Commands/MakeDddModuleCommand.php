<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Console\Command\Command as CommandAlias;

/**
 * 创建 DDD 架构模块
 */
class MakeDddModuleCommand extends Command
{
    protected $signature = 'module:make-ddd {name : 模块名称}';

    protected $description = '创建基于 DDD 架构的模块';

    /**
     * DDD 目录结构
     */
    private array $directories = [
        'app/Application/Ports/Outbound',
        'app/Application/Services',
        'app/Application/Commands',
        'app/Application/Queries',
        'app/Application/DTOs',
        'app/Domain/Contracts',
        'app/Domain/Entities',
        'app/Domain/ValueObjects',
        'app/Domain/Repositories',
        'app/Domain/Services',
        'app/Domain/Events',
        'app/Infrastructure/Persistence/Eloquent/Models',
        'app/Infrastructure/Persistence/Eloquent/Repositories',
        'app/Infrastructure/Authentication',
        'app/Infrastructure/Authorization',
        'app/Infrastructure/Security',
        'app/Interfaces/Controllers',
        'app/Interfaces/Requests',
        'app/Interfaces/Resources/Admin',
        'app/Interfaces/Middleware',
        'app/Interfaces/Attributes',
        'app/Interfaces/Scanners',
        'app/Interfaces/Console/Commands',
        'app/Providers',
        'config',
        'database/migrations',
        'database/seeders',
        'routes',
        'tests/Feature',
        'tests/Unit',
    ];

    /** 执行模块脚手架：创建目录结构、生成基础文件并注册模块启用状态。 */
    public function handle(): int
    {
        $name = $this->argument('name');
        $moduleName = Str::studly($name);
        $modulePath = base_path("Modules/{$moduleName}");

        if (File::isDirectory($modulePath)) {
            $this->error("模块 {$moduleName} 已存在!");

            return CommandAlias::FAILURE;
        }

        $this->info("正在创建 DDD 模块: {$moduleName}");

        // 创建目录结构
        foreach ($this->directories as $dir) {
            $path = "{$modulePath}/{$dir}";
            File::makeDirectory($path, 0755, true);
            File::put("{$path}/.gitkeep", '');
            $this->line("  [创建目录] {$dir}");
        }

        // 生成基础文件
        $this->generateServiceProvider($modulePath, $moduleName);
        $this->generateRouteServiceProvider($modulePath, $moduleName);
        $this->generateConfig($modulePath, $moduleName);
        $this->generateRoutes($modulePath, $moduleName);
        $this->generateComposerJson($modulePath, $moduleName);
        $this->generateModuleJson($modulePath, $moduleName);

        // 更新 modules_statuses.json
        $this->updateModuleStatus($moduleName);

        $this->info("模块 {$moduleName} 创建成功!");
        $this->newLine();
        $this->info('下一步:');
        $this->line('  1. 在 app/Domain/Entities/ 创建实体类');
        $this->line('  2. 在 app/Domain/Repositories/ 定义仓储接口');
        $this->line('  3. 在 app/Infrastructure/Persistence/Eloquent/ 实现模型和仓储');
        $this->line('  4. 在 app/Application/Ports/Outbound 定义外部能力端口');
        $this->line('  5. 在 app/Application/Commands、Queries、DTOs 定义用例输入输出');
        $this->line('  6. 在 app/Application/Services/ 编排用例');
        $this->line('  7. 在 app/Interfaces/Controllers/ 创建控制器');

        return Command::SUCCESS;
    }

    /** 生成模块 ServiceProvider（含配置加载与仓储绑定占位）。 */
    private function generateServiceProvider(string $modulePath, string $moduleName): void
    {
        $content = <<<PHP
<?php

declare(strict_types=1);

namespace Modules\\{$moduleName}\\Providers;

use Illuminate\Support\ServiceProvider;

class {$moduleName}ServiceProvider extends ServiceProvider
{
    protected string \$moduleName = '{$moduleName}';
    protected string \$moduleNameLower = '{$this->lower($moduleName)}';

    public function boot(): void
    {
        \$this->registerConfig();
        \$this->loadMigrationsFrom(module_path(\$this->moduleName, 'database/migrations'));
    }

    public function register(): void
    {
        \$this->app->register(RouteServiceProvider::class);
        \$this->registerRepositories();
    }

    protected function registerConfig(): void
    {
        \$this->publishes([
            module_path(\$this->moduleName, 'config/config.php') => config_path(\$this->moduleNameLower . '.php'),
        ], 'config');

        \$this->mergeConfigFrom(
            module_path(\$this->moduleName, 'config/config.php'),
            \$this->moduleNameLower
        );
    }

    protected function registerRepositories(): void
    {
        // 注册仓储绑定
        // \$this->app->bind(
        //     \\Modules\\{$moduleName}\\Domain\\Repositories\\ExampleRepositoryInterface::class,
        //     \\Modules\\{$moduleName}\\Infrastructure\\Persistence\\Eloquent\\Repositories\\ExampleRepository::class
        // );
    }
}

PHP;

        File::put("{$modulePath}/app/Providers/{$moduleName}ServiceProvider.php", $content);
        $this->line("  [创建文件] app/Providers/{$moduleName}ServiceProvider.php");
    }

    /** 生成路由 ServiceProvider（统一挂载 /api 前缀）。 */
    private function generateRouteServiceProvider(string $modulePath, string $moduleName): void
    {
        $content = <<<PHP
<?php

declare(strict_types=1);

namespace Modules\\{$moduleName}\\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    protected string \$name = '{$moduleName}';

    public function boot(): void
    {
        parent::boot();
    }

    public function map(): void
    {
        \$this->mapApiRoutes();
    }

    protected function mapApiRoutes(): void
    {
        // 统一挂 /api 前缀；模块路径前缀由 routes/api.php 控制，最终为 /api/admin/{module}/...
        Route::middleware('api')
            ->prefix('api')
            ->name('api.')
            ->group(module_path(\$this->name, 'routes/api.php'));
    }
}

PHP;

        File::put("{$modulePath}/app/Providers/RouteServiceProvider.php", $content);
        $this->line('  [创建文件] app/Providers/RouteServiceProvider.php');
    }

    /** 生成模块 config/config.php 基础配置文件。 */
    private function generateConfig(string $modulePath, string $moduleName): void
    {
        $content = <<<PHP
<?php

return [
    'name' => '{$moduleName}',
];

PHP;

        File::put("{$modulePath}/config/config.php", $content);
        $this->line('  [创建文件] config/config.php');
    }

    /** 生成 routes/api.php，预置仅需登录与需要权限两组中间件分组。 */
    private function generateRoutes(string $modulePath, string $moduleName): void
    {
        $moduleNameLower = $this->lower($moduleName);
        $content = <<<PHP
<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| {$moduleName} API Routes
|--------------------------------------------------------------------------
|
| 路由统一挂载到 /api/admin/{$moduleNameLower}/... 下：
| RouteServiceProvider 提供 /api 前缀，本文件提供 admin/{$moduleNameLower} 前缀。
*/

Route::prefix('admin/{$moduleNameLower}')->group(function () {
    Route::middleware(['admin.auth'])->group(function () {
        // 在此添加只需要登录的后台路由
    });

    Route::middleware(['admin.permission'])->group(function () {
        // 在此添加需要权限验证的后台路由
    });
});

PHP;

        File::put("{$modulePath}/routes/api.php", $content);
        $this->line('  [创建文件] routes/api.php');
    }

    /** 生成 composer.json（PSR-4 自动加载与服务提供者注册）。 */
    private function generateComposerJson(string $modulePath, string $moduleName): void
    {
        $moduleNameLower = $this->lower($moduleName);
        $content = <<<JSON
{
    "name": "modules/{$moduleNameLower}",
    "description": "{$moduleName} Module",
    "keywords": [
        "laravel",
        "module",
        "{$moduleNameLower}"
    ],
    "license": "MIT",
    "autoload": {
        "psr-4": {
            "Modules\\\\{$moduleName}\\\\": "app/",
            "Modules\\\\{$moduleName}\\\\Database\\\\Seeders\\\\": "database/seeders/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "Modules\\\\{$moduleName}\\\\Tests\\\\": "tests/"
        }
    },
    "extra": {
        "laravel": {
            "providers": [
                "Modules\\\\{$moduleName}\\\\Providers\\\\{$moduleName}ServiceProvider"
            ]
        }
    }
}

JSON;

        File::put("{$modulePath}/composer.json", $content);
        $this->line('  [创建文件] composer.json');
    }

    /** 生成 module.json（nwidart/modules 模块清单）。 */
    private function generateModuleJson(string $modulePath, string $moduleName): void
    {
        $moduleNameLower = $this->lower($moduleName);
        $content = <<<JSON
{
    "name": "{$moduleName}",
    "alias": "{$moduleNameLower}",
    "description": "{$moduleName} Module",
    "keywords": [],
    "priority": 0,
    "providers": [
        "Modules\\\\{$moduleName}\\\\Providers\\\\{$moduleName}ServiceProvider"
    ],
    "files": []
}

JSON;

        File::put("{$modulePath}/module.json", $content);
        $this->line('  [创建文件] module.json');
    }

    /** 在 modules_statuses.json 中将新模块标记为启用。 */
    private function updateModuleStatus(string $moduleName): void
    {
        $statusFile = base_path('modules_statuses.json');
        $statuses = [];

        if (File::exists($statusFile)) {
            $content = File::get($statusFile);
            if (! empty($content)) {
                $statuses = json_decode($content, true) ?? [];
            }
        }

        $statuses[$moduleName] = true;

        File::put($statusFile, json_encode($statuses, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->line('  [更新状态] modules_statuses.json');
    }

    /** 模块名转为小写蛇形（用于前缀、别名等）。 */
    private function lower(string $value): string
    {
        return Str::lower(Str::snake($value));
    }
}
