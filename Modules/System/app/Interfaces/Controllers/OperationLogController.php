<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Shared\Application\Queries\OperationLogQuery;
use Shared\Application\Services\OperationLogService;
use Shared\Domain\Exceptions\ErrorCode\AuditErrorCode;
use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;
use Shared\Domain\OperationLogs\BusinessDomain;
use Shared\Domain\OperationLogs\OperationAction;
use Shared\Interfaces\Attributes\Permission;
use Shared\Interfaces\Controllers\AdminBaseController;
use Shared\Interfaces\Resources\OperationLogResource;

/** 操作日志查询控制器（只读）。 */
class OperationLogController extends AdminBaseController
{
    /** 注入操作日志应用服务。 */
    public function __construct(private readonly OperationLogService $operationLogService) {}

    /** 分页查询操作日志，按业务域、操作类型、操作者、目标、时间区间等过滤。 */
    #[Permission(code: 'system:operation_log:list', name: '操作日志列表', menuCode: 'system:operation_log')]
    public function index(Request $request): JsonResponse
    {
        $businessDomain = null;
        if ($request->filled('business_domain')) {
            $businessDomain = BusinessDomain::tryFrom((string) $request->input('business_domain'));
            if ($businessDomain === null) {
                return $this->error(AuditErrorCode::OPERATION_LOG_DOMAIN_INVALID);
            }
        }

        $action = null;
        if ($request->filled('action')) {
            $action = OperationAction::tryFrom((string) $request->input('action'));
            if ($action === null) {
                return $this->error(SystemErrorCode::PARAM_INVALID, '操作类型无效');
            }
        }

        $query = new OperationLogQuery(
            businessDomain: $businessDomain,
            businessType: $request->input('business_type'),
            businessId: $request->input('business_id'),
            action: $action,
            operatorId: $request->filled('operator_id') ? (int) $request->input('operator_id') : null,
            targetType: $request->input('target_type'),
            targetId: $request->input('target_id'),
            keyword: $request->input('keyword'),
            startTime: $request->input('start_time'),
            endTime: $request->input('end_time'),
            page: (int) $request->input('page', 1),
            perPage: (int) $request->input('per_page', 15)
        );

        $result = $this->operationLogService->paginate($query);
        $data = array_map(
            fn ($operationLog) => new OperationLogResource($operationLog),
            $result['data']
        );

        return $this->paginate($data, $result['total'], $query->page, $query->perPage);
    }

    /** 查询单条操作日志详情，不存在返回 404。 */
    #[Permission(code: 'system:operation_log:show', name: '操作日志详情', menuCode: 'system:operation_log')]
    public function show(int $id): JsonResponse
    {
        $operationLog = $this->operationLogService->findById($id);
        if ($operationLog === null) {
            return $this->error(AuditErrorCode::OPERATION_LOG_NOT_FOUND, httpStatus: 404);
        }

        return $this->success(new OperationLogResource($operationLog));
    }
}
