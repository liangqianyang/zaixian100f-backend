<?php

declare(strict_types=1);

namespace Shared\Interfaces\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Shared\Domain\Exceptions\ErrorCode\ErrorCodeRegistry;
use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;
use Shared\Domain\Exceptions\ErrorCodeInterface;
use Shared\Domain\Exceptions\WarningException;

/**
 * 公共基础控制器：统一 JSON 响应。
 *
 * 所有模块的 Controller 应继承本类（或继承各模块继承自本类的 BaseController）。
 * 统一响应结构：{ code, message, data }，成功 code=0，业务错误 code 为错误码枚举。
 */
abstract class BaseController extends Controller
{
    /**
     * 成功响应
     */
    protected function success(mixed $data = null, string $message = '操作成功'): JsonResponse
    {
        return response()->json([
            'code' => 0,
            'message' => $message,
            'data' => $data,
        ]);
    }

    /**
     * 错误响应
     *
     * @param  ErrorCodeInterface  $code  错误码枚举
     * @param  string|null  $message  错误消息
     * @param  mixed  $data  附加数据
     * @param  int  $httpStatus  HTTP 状态码
     */
    protected function error(
        ErrorCodeInterface $code = SystemErrorCode::OPERATION_FAILED,
        ?string $message = null,
        mixed $data = null,
        int $httpStatus = 400
    ): JsonResponse {
        ErrorCodeRegistry::assertRegistered($code);

        $businessCode = $code->getCode();
        $message = $message ?? $code->getMessage();
        $httpStatus = ErrorCodeRegistry::httpStatusFor($code, $httpStatus);

        return response()->json([
            'code' => $businessCode,
            'message' => $message,
            'data' => $data,
        ], $httpStatus);
    }

    /**
     * 抛出业务异常（由全局异常处理器统一渲染）
     *
     * @param  ErrorCodeInterface  $code  错误码枚举
     * @param  string|null  $message  错误消息
     * @param  mixed  $data  附加数据
     *
     * @throws WarningException
     */
    protected function fail(
        ErrorCodeInterface $code,
        ?string $message = null,
        mixed $data = null
    ) {
        throw new WarningException($code, $message, $data);
    }

    /**
     * 分页响应
     *
     * @param  array<int, mixed>  $data
     */
    protected function paginate(array $data, int $total, int $page = 1, int $perPage = 15): JsonResponse
    {
        return response()->json([
            'code' => 0,
            'message' => '操作成功',
            'data' => [
                'list' => $data,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
            ],
        ]);
    }
}
