<?php

use Illuminate\Support\Facades\Route;
use Modules\System\Interfaces\Controllers\AdminUserController;
use Modules\System\Interfaces\Controllers\AuthController;
use Modules\System\Interfaces\Controllers\BehaviorLogController;
use Modules\System\Interfaces\Controllers\MenuController;
use Modules\System\Interfaces\Controllers\OperationLogController;
use Modules\System\Interfaces\Controllers\PermissionController;
use Modules\System\Interfaces\Controllers\RoleController;

/*
|--------------------------------------------------------------------------
| Admin API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->group(function () {
    // 认证相关（无需登录）
    Route::post('/login', [AuthController::class, 'login']);

    // 需要登录的路由
    Route::middleware(['admin.auth'])->group(function () {
        // 认证
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
    });

    // 需要权限验证的路由
    Route::middleware(['admin.permission'])->group(function () {
        // 用户管理
        Route::apiResource('admin-users', AdminUserController::class);

        // 菜单管理
        Route::get('menus/tree', [MenuController::class, 'tree']);
        Route::apiResource('menus', MenuController::class);

        // 角色管理
        Route::get('roles/all', [RoleController::class, 'all']);
        Route::apiResource('roles', RoleController::class);

        // 权限管理
        Route::get('permissions/all', [PermissionController::class, 'all']);
        Route::apiResource('permissions', PermissionController::class);

        // 操作日志
        Route::get('operation-logs', [OperationLogController::class, 'index']);
        Route::get('operation-logs/{id}', [OperationLogController::class, 'show']);

        // 行为日志
        Route::get('behavior-logs', [BehaviorLogController::class, 'index']);
        Route::get('behavior-logs/{id}', [BehaviorLogController::class, 'show']);
    });
});
