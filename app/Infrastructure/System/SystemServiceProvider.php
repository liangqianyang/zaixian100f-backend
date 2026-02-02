<?php

declare(strict_types=1);

namespace App\Infrastructure\System;

use Illuminate\Support\ServiceProvider;
use App\Domain\System\Repositories\AdminUserRepositoryInterface;
use App\Domain\System\Repositories\RoleRepositoryInterface;
use App\Domain\System\Repositories\MenuRepositoryInterface;
use App\Domain\System\Repositories\PermissionRepositoryInterface;
use App\Infrastructure\System\Persistence\Eloquent\Repositories\AdminUserRepository;
use App\Infrastructure\System\Persistence\Eloquent\Repositories\RoleRepository;
use App\Infrastructure\System\Persistence\Eloquent\Repositories\MenuRepository;
use App\Infrastructure\System\Persistence\Eloquent\Repositories\PermissionRepository;
use App\Infrastructure\System\Authorization\CasbinManager;

/**
 * System 领域基础设施服务提供者
 */
class SystemServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // 仓储绑定
        $this->app->bind(AdminUserRepositoryInterface::class, AdminUserRepository::class);
        $this->app->bind(RoleRepositoryInterface::class, RoleRepository::class);
        $this->app->bind(MenuRepositoryInterface::class, MenuRepository::class);
        $this->app->bind(PermissionRepositoryInterface::class, PermissionRepository::class);

        // Casbin 管理器
        $this->app->singleton(CasbinManager::class, fn() => new CasbinManager());
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // 加载领域迁移文件
        $this->loadMigrationsFrom(__DIR__ . '/Persistence/Migrations');

        // 注册中间件别名
        $router = $this->app['router'];
        $router->aliasMiddleware('jwt.auth', \App\Interfaces\Http\Middleware\JwtAuthMiddleware::class);
        $router->aliasMiddleware('jwt.refresh', \App\Interfaces\Http\Middleware\TokenRefreshMiddleware::class);
        $router->aliasMiddleware('permission', \App\Interfaces\Http\Middleware\PermissionMiddleware::class);
    }
}
