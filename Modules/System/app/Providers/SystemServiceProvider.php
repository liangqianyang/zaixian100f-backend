<?php

namespace Modules\System\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Modules\System\Application\Ports\Outbound\PermissionScannerInterface;
use Modules\System\Application\Ports\Outbound\PolicyEnforcerInterface;
use Modules\System\Application\Ports\Outbound\PolicySynchronizerInterface;
use Modules\System\Application\Ports\Outbound\TokenServiceInterface;
use Modules\System\Domain\Contracts\PasswordHasherInterface;
use Modules\System\Domain\Repositories\AdminUserRepositoryInterface;
use Modules\System\Domain\Repositories\MenuRepositoryInterface;
use Modules\System\Domain\Repositories\PermissionRepositoryInterface;
use Modules\System\Domain\Repositories\RoleRepositoryInterface;
use Modules\System\Infrastructure\Authentication\JwtTokenService;
use Modules\System\Infrastructure\Authorization\CasbinManager;
use Modules\System\Infrastructure\Authorization\CasbinPolicyEnforcer;
use Modules\System\Infrastructure\Authorization\CasbinPolicySynchronizer;
use Modules\System\Infrastructure\Persistence\Eloquent\Repositories\AdminUserRepository;
use Modules\System\Infrastructure\Persistence\Eloquent\Repositories\MenuRepository;
use Modules\System\Infrastructure\Persistence\Eloquent\Repositories\PermissionRepository;
use Modules\System\Infrastructure\Persistence\Eloquent\Repositories\RoleRepository;
use Modules\System\Infrastructure\Security\LaravelPasswordHasher;
use Modules\System\Interfaces\Scanners\ControllerPermissionScanner;
use Nwidart\Modules\Traits\PathNamespace;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class SystemServiceProvider extends ServiceProvider
{
    use PathNamespace;

    protected string $name = 'System';

    protected string $nameLower = 'system';

    /**
     * Boot the application events.
     */
    public function boot(): void
    {
        $this->registerCommands();
        $this->registerCommandSchedules();
        $this->registerTranslations();
        $this->registerConfig();
        $this->registerViews();
        $this->loadMigrationsFrom(module_path($this->name, 'database/migrations'));

        // 注册中间件别名
        $router = $this->app['router'];
        $router->aliasMiddleware('jwt.auth', \Modules\System\Interfaces\Middleware\JwtAuthMiddleware::class);
        $router->aliasMiddleware('jwt.refresh', \Modules\System\Interfaces\Middleware\TokenRefreshMiddleware::class);
        $router->aliasMiddleware('permission', \Modules\System\Interfaces\Middleware\PermissionMiddleware::class);
        $router->aliasMiddleware('behavior.log', \Modules\System\Interfaces\Middleware\BehaviorLogMiddleware::class);
        $router->middlewareGroup('admin.auth', ['jwt.auth', 'jwt.refresh', 'behavior.log']);
        $router->middlewareGroup('admin.permission', ['jwt.auth', 'jwt.refresh', 'behavior.log', 'permission']);
    }

    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);

        // 仓储绑定
        $this->app->bind(AdminUserRepositoryInterface::class, AdminUserRepository::class);
        $this->app->bind(RoleRepositoryInterface::class, RoleRepository::class);
        $this->app->bind(MenuRepositoryInterface::class, MenuRepository::class);
        $this->app->bind(PermissionRepositoryInterface::class, PermissionRepository::class);

        // Casbin 管理器
        $this->app->singleton(CasbinManager::class, fn () => new CasbinManager);
        $this->app->bind(PolicyEnforcerInterface::class, CasbinPolicyEnforcer::class);
        $this->app->bind(PermissionScannerInterface::class, ControllerPermissionScanner::class);
        $this->app->bind(PolicySynchronizerInterface::class, CasbinPolicySynchronizer::class);
        $this->app->bind(TokenServiceInterface::class, JwtTokenService::class);
        $this->app->bind(PasswordHasherInterface::class, LaravelPasswordHasher::class);
    }

    /**
     * Register commands in the format of Command::class
     */
    protected function registerCommands(): void
    {
        $this->commands([
            \Modules\System\Interfaces\Console\Commands\ScanPermissionsCommand::class,
            \Modules\System\Interfaces\Console\Commands\MakeDddModuleCommand::class,
            \Modules\System\Interfaces\Console\Commands\MakeEntityCommand::class,
            \Modules\System\Interfaces\Console\Commands\MakeValueObjectCommand::class,
        ]);
    }

    /**
     * Register command Schedules.
     */
    protected function registerCommandSchedules(): void
    {
        // $this->app->booted(function () {
        //     $schedule = $this->app->make(Schedule::class);
        //     $schedule->command('inspire')->hourly();
        // });
    }

    /**
     * Register translations.
     */
    public function registerTranslations(): void
    {
        $langPath = resource_path('lang/modules/'.$this->nameLower);

        if (is_dir($langPath)) {
            $this->loadTranslationsFrom($langPath, $this->nameLower);
            $this->loadJsonTranslationsFrom($langPath);
        } else {
            $this->loadTranslationsFrom(module_path($this->name, 'lang'), $this->nameLower);
            $this->loadJsonTranslationsFrom(module_path($this->name, 'lang'));
        }
    }

    /**
     * Register config.
     */
    protected function registerConfig(): void
    {
        $relativeConfigPath = config('modules.paths.generator.config.path');
        $configPath = module_path($this->name, $relativeConfigPath);

        if (is_dir($configPath)) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($configPath));

            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $relativePath = str_replace($configPath.DIRECTORY_SEPARATOR, '', $file->getPathname());
                    $configKey = $this->nameLower.'.'.str_replace([DIRECTORY_SEPARATOR, '.php'], ['.', ''], $relativePath);
                    $key = ($relativePath === 'config.php') ? $this->nameLower : $configKey;

                    $this->publishes([$file->getPathname() => config_path($relativePath)], 'config');
                    $this->mergeConfigFrom($file->getPathname(), $key);
                }
            }
        }
    }

    /**
     * Register views.
     */
    public function registerViews(): void
    {
        $viewPath = resource_path('views/modules/'.$this->nameLower);
        $sourcePath = module_path($this->name, 'resources/views');

        $this->publishes([$sourcePath => $viewPath], ['views', $this->nameLower.'-module-views']);

        $this->loadViewsFrom(array_merge($this->getPublishableViewPaths(), [$sourcePath]), $this->nameLower);

        $componentNamespace = $this->module_namespace($this->name, $this->app_path(config('modules.paths.generator.component-class.path')));
        Blade::componentNamespace($componentNamespace, $this->nameLower);
    }

    /**
     * Get the services provided by the provider.
     */
    public function provides(): array
    {
        return [];
    }

    private function getPublishableViewPaths(): array
    {
        $paths = [];
        foreach (config('view.paths') as $path) {
            if (is_dir($path.'/modules/'.$this->nameLower)) {
                $paths[] = $path.'/modules/'.$this->nameLower;
            }
        }

        return $paths;
    }
}
