<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Shared\Application\Queries\BehaviorLogQuery;
use Shared\Application\Services\BehaviorLogService;
use Shared\Domain\Exceptions\ErrorCode\AuditErrorCode;
use Shared\Interfaces\Attributes\Permission;
use Shared\Interfaces\Controllers\AdminBaseController;
use Shared\Interfaces\Resources\BehaviorLogResource;

/** 行为日志查询控制器（只读）。 */
class BehaviorLogController extends AdminBaseController
{
    /** 注入行为日志应用服务。 */
    public function __construct(private readonly BehaviorLogService $behaviorLogService) {}

    /** 分页查询行为日志，支持按行为名、用户、路径、方法、状态码、时间区间等过滤。 */
    #[Permission(code: 'system:behavior_log:list', name: '行为日志列表', menuCode: 'system:behavior_log')]
    public function index(Request $request): JsonResponse
    {
        $query = new BehaviorLogQuery(
            actionName: $request->input('action_name'),
            userId: $request->filled('user_id') ? (int) $request->input('user_id') : null,
            path: $request->input('path'),
            method: $request->input('method'),
            statusCode: $request->filled('status_code') ? (int) $request->input('status_code') : null,
            keyword: $request->input('keyword'),
            startTime: $request->input('start_time'),
            endTime: $request->input('end_time'),
            page: (int) $request->input('page', 1),
            perPage: (int) $request->input('per_page', 15)
        );

        $result = $this->behaviorLogService->paginate($query);
        $data = array_map(
            fn ($behaviorLog) => new BehaviorLogResource($behaviorLog),
            $result['data']
        );

        return $this->paginate($data, $result['total'], $query->page, $query->perPage);
    }

    /** 查询单条行为日志详情，不存在返回 404。 */
    #[Permission(code: 'system:behavior_log:show', name: '行为日志详情', menuCode: 'system:behavior_log')]
    public function show(int $id): JsonResponse
    {
        $behaviorLog = $this->behaviorLogService->findById($id);
        if ($behaviorLog === null) {
            return $this->error(AuditErrorCode::BEHAVIOR_LOG_NOT_FOUND, httpStatus: 404);
        }

        return $this->success(new BehaviorLogResource($behaviorLog));
    }
}
