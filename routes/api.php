<?php

use Illuminate\Support\Facades\Route;
use App\Interfaces\Http\Controllers\Admin\AuthController;
use App\Interfaces\Http\Controllers\Admin\AdminUserController;

/*
|--------------------------------------------------------------------------
| Admin API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->group(function () {
    // 认证相关（无需登录）
    Route::post('/login', [AuthController::class, 'login']);

    // 需要登录的路由
    Route::middleware(['jwt.auth', 'jwt.refresh'])->group(function () {
        // 认证
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/refresh', [AuthController::class, 'refresh']);

        // 需要权限验证的路由
        Route::middleware(['permission'])->group(function () {
            // 用户管理
            Route::apiResource('admin-users', AdminUserController::class);
        });
    });
});
