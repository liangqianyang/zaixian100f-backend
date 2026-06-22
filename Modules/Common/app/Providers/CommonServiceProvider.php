<?php

declare(strict_types=1);

namespace Modules\Common\Providers;

use Illuminate\Support\ServiceProvider;

class CommonServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Common';

    protected string $moduleNameLower = 'common';

    public function boot(): void
    {
        $this->registerConfig();
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
        $this->registerBindings();
    }

    protected function registerConfig(): void
    {
        $this->publishes([
            module_path($this->moduleName, 'config/config.php') => config_path($this->moduleNameLower.'.php'),
        ], 'config');

        $this->mergeConfigFrom(
            module_path($this->moduleName, 'config/config.php'),
            $this->moduleNameLower
        );
    }

    protected function registerBindings(): void
    {
        // 仓储（无状态，单例）
        $this->app->singleton(
            \Modules\Common\Domain\Repositories\ConfigRepositoryInterface::class,
            \Modules\Common\Infrastructure\Persistence\Eloquent\Repositories\ConfigRepository::class
        );

        // 当前环境端口（Application 通过端口取环境，不直接依赖 Facade）
        $this->app->singleton(
            \Modules\Common\Application\Ports\Outbound\CurrentEnvProviderInterface::class,
            \Modules\Common\Infrastructure\Support\CurrentEnvProvider::class
        );

        // 应用服务单例（setting() 高频调用，避免重复实例化）
        $this->app->singleton(
            \Modules\Common\Application\Services\ConfigService::class
        );
    }
}
