<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Controllers;

use Shared\Domain\Exceptions\ErrorCodeInterface;
use Shared\Domain\Exceptions\WarningException;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

/**
 * 基础控制器
 */
abstract class BaseController extends Controller
{
    /**
     * 成功响应
     *
     * @param mixed $data
     * @param string $message
     * @return JsonResponse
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
     * @param ErrorCodeInterface|int|string $code 错误码枚举或整数错误码
     * @param string|null $message 错误消息
     * @param mixed $data 附加数据
     * @param int $httpStatus HTTP 状态码
     * @return JsonResponse
     */
    protected function error(
        ErrorCodeInterface|int|string $code = 100004,
        ?string                       $message = null,
        mixed                         $data = null,
        int                           $httpStatus = 400
    ): JsonResponse
    {
        // 兼容旧版调用方式: error('消息')
        if (is_string($code)) {
            $message = $code;
            $code = 100004;
        }

        if ($code instanceof ErrorCodeInterface) {
            $businessCode = $code->getCode();
            $message = $message ?? $code->getMessage();
        } else {
            $businessCode = $code;
            $message = $message ?? '操作失败';
        }

        return response()->json([
            'code' => $businessCode,
            'message' => $message,
            'data' => $data,
        ], $httpStatus);
    }

    /**
     * 抛出业务异常
     *
     * @param ErrorCodeInterface|int $code 错误码枚举或整数错误码
     * @param string|null $message 错误消息
     * @param mixed $data 附加数据
     * @throws WarningException
     */
    protected function fail(
        ErrorCodeInterface|int $code,
        ?string                $message = null,
        mixed                  $data = null
    )
    {
        throw new WarningException($code, $message, $data);
    }

    /**
     * 分页响应
     *
     * @param array $data
     * @param int $total
     * @param int $page
     * @param int $perPage
     * @return JsonResponse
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
