<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Common\Interfaces\Controllers\ConfigController;
use Modules\Common\Interfaces\Controllers\OssController;

/*
|--------------------------------------------------------------------------
| Common API Routes
|--------------------------------------------------------------------------
|
| 路由统一挂载到 /api/admin/common/... 下：
| RouteServiceProvider 提供 /api 前缀，本文件提供 admin/common 前缀。
*/

Route::prefix('admin/common')->group(function () {
    Route::get('oss/policy', [OssController::class, 'policy']);
    Route::middleware(['admin.auth'])->group(function () {
        // 在此添加只需要登录的后台路由
    });

    Route::middleware(['admin.permission'])->group(function () {
        // groups 必须在 apiResource 之前，避免被 {config} 当成 show
        Route::get('configs/groups', [ConfigController::class, 'groups']);
        Route::apiResource('configs', ConfigController::class);
    });
});
