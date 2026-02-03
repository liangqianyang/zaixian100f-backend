<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers\Admin;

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
     */
    protected function error(string $message = '操作失败', int $code = 400): JsonResponse
    {
        return response()->json([
            'code' => $code,
            'message' => $message,
        ], $code);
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
