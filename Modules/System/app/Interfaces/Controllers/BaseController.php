<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use InvalidArgumentException;
use Shared\Domain\Exceptions\ErrorCode\ErrorCodeRegistry;
use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;
use Shared\Domain\Exceptions\ErrorCodeInterface;
use Shared\Domain\Exceptions\WarningException;

/**
 * 基础控制器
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

    protected function invalidArgumentError(InvalidArgumentException $exception): JsonResponse
    {
        $message = $exception->getMessage();

        return $this->error($this->errorCodeForInvalidArgument($message), $message);
    }

    private function errorCodeForInvalidArgument(string $message): ErrorCodeInterface
    {
        if (str_contains($message, '不存在')) {
            return SystemErrorCode::DATA_NOT_FOUND;
        }

        if (str_contains($message, '已存在')) {
            return SystemErrorCode::DATA_ALREADY_EXISTS;
        }

        if (str_contains($message, '失败') || str_contains($message, '无法')) {
            return SystemErrorCode::OPERATION_FAILED;
        }

        return SystemErrorCode::PARAM_INVALID;
    }

    /**
     * 抛出业务异常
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
