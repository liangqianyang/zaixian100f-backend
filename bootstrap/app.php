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

            return null;
        });

        // 处理验证异常，转换为统一的错误码格式
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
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

            return null;
        });

        // 仅处理 Domain/Application 层抛出的 InvalidArgumentException，
        // 忽略 PHP 内置和第三方库的同名异常。
        $exceptions->render(function (\InvalidArgumentException $e, Request $request) {
            $ns = (new \ReflectionClass($e))->getNamespaceName();
            if ($ns !== '' && ! str_starts_with($ns, 'Modules\\') && ! str_starts_with($ns, 'Shared\\')) {
                return null;
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                Log::warning($e->getMessage(), [
                    'code' => SystemErrorCode::PARAM_INVALID->getCode(),
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                ]);

                return response()->json([
                    'code' => SystemErrorCode::PARAM_INVALID->getCode(),
                    'message' => $e->getMessage() ?: SystemErrorCode::PARAM_INVALID->getMessage(),
                    'data' => null,
                ], 400);
            }

            return null;
        });
    })->create();
