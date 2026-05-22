<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Shared\Domain\Exceptions\BusinessException;
use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // 处理业务异常
        $exceptions->render(function (BusinessException $e, Request $request) {
            // 根据异常类型记录不同级别的日志
            $logLevel = $e->getLogLevel();
            Log::{$logLevel}($e->getMessage(), [
                'code' => $e->getBusinessCode(),
                'data' => $e->getData(),
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'trace' => $e->getTraceAsString(),
            ]);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json($e->toArray(), $e->getHttpStatusCode());
            }
        });

        // 处理验证异常，转换为统一的错误码格式
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                // 验证异常记录为 warning 级别
                Log::warning($e->getMessage(), [
                    'code' => SystemErrorCode::PARAM_INVALID->getCode(),
                    'errors' => $e->errors(),
                    'url' => $request->fullUrl(),
                ]);

                return response()->json([
                    'code' => SystemErrorCode::PARAM_INVALID->getCode(),
                    'message' => SystemErrorCode::PARAM_INVALID->getMessage(),
                    'data' => $e->errors(),
                ], 422);
            }
        });
    })->create();
