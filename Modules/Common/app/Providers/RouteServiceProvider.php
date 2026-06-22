<?php

declare(strict_types=1);

namespace Modules\Common\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    protected string $name = 'Common';

    public function boot(): void
    {
        parent::boot();
    }

    public function map(): void
    {
        $this->mapApiRoutes();
    }

    protected function mapApiRoutes(): void
    {
        // 统一挂 /api 前缀；模块路径前缀由 routes/api.php 控制，最终为 /api/admin/{module}/...
        Route::middleware('api')
            ->prefix('api')
            ->name('api.')
            ->group(module_path($this->name, 'routes/api.php'));
    }
}
