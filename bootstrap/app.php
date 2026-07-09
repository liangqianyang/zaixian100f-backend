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
        // 业务异常：getLogLevel() 返回 null 时静默（校验类不刷日志），仅 Warning/Error 级记录
        $exceptions->render(function (BusinessException $e, Request $request) {
            $logLevel = $e->getLogLevel();
            if ($logLevel !== null) {
                $context = [
                    'code' => $e->getBusinessCode(),
                    'data' => $e->getData(),
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                ];
                // 仅 error 级记录调用栈用于排查;warning 级(鉴权等)无需 trace
                if ($logLevel === 'error') {
                    $context['trace'] = $e->getTraceAsString();
                }
                Log::{$logLevel}($e->getMessage(), $context);
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json($e->toArray(), $e->getHttpStatusCode());
            }

            return null;
        });

        // 验证异常（FormRequest 字段校验）：仅返回统一错误码，不记应用日志（高频校验噪声）
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'code' => SystemErrorCode::PARAM_INVALID->getCode(),
                    'message' => SystemErrorCode::PARAM_INVALID->getMessage(),
                    'data' => $e->errors(),
                ], 422);
            }

            return null;
        });

        // 仅处理 Domain/Application 层抛出的 InvalidArgumentException，
        // 忽略 PHP 内置和第三方库的同名异常。仅返回错误码，不记应用日志。
        $exceptions->render(function (\InvalidArgumentException $e, Request $request) {
            $ns = (new \ReflectionClass($e))->getNamespaceName();
            if ($ns !== '' && ! str_starts_with($ns, 'Modules\\') && ! str_starts_with($ns, 'Shared\\')) {
                return null;
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'code' => SystemErrorCode::PARAM_INVALID->getCode(),
                    'message' => $e->getMessage() ?: SystemErrorCode::PARAM_INVALID->getMessage(),
                    'data' => null,
                ], 400);
            }

            return null;
        });
    })->create();
