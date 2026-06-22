<?php

declare(strict_types=1);

namespace Modules\Common\Interfaces\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Common\Application\Commands\CreateConfigCommand;
use Modules\Common\Application\Commands\UpdateConfigCommand;
use Modules\Common\Application\Services\ConfigService;
use Modules\Common\Domain\ValueObjects\ConfigEnv;
use Modules\Common\Interfaces\Requests\StoreConfigRequest;
use Modules\Common\Interfaces\Requests\UpdateConfigRequest;
use Modules\Common\Interfaces\Resources\Admin\ConfigResource;
use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;
use Shared\Interfaces\Attributes\Permission;
use Shared\Interfaces\Controllers\AdminBaseController;

/**
 * 系统配置管理控制器
 */
class ConfigController extends AdminBaseController
{
    /** 注入配置应用服务。 */
    public function __construct(
        private readonly ConfigService $configService
    ) {}

    /** 分页查询配置列表，支持 group/env/key 过滤。 */
    #[Permission(code: 'common:config:list', name: '配置列表', menuCode: 'common:config')]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['group', 'env', 'key']);
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 15);

        $result = $this->configService->paginate($filters, $page, $perPage);
        $data = array_map(fn ($config) => new ConfigResource($config), $result['data']);

        return $this->paginate($data, $result['total'], $page, $perPage);
    }

    /** 返回所有已使用的分组标签（供下拉筛选）。 */
    #[Permission(code: 'common:config:groups', name: '配置分组', menuCode: 'common:config')]
    public function groups(): JsonResponse
    {
        return $this->success($this->configService->allGroups());
    }

    /** 查询单条配置详情，不存在返回 404。 */
    #[Permission(code: 'common:config:show', name: '配置详情', menuCode: 'common:config')]
    public function show(int $id): JsonResponse
    {
        $config = $this->configService->findById($id);
        if ($config === null) {
            return $this->error(SystemErrorCode::DATA_NOT_FOUND, '配置不存在', httpStatus: 404);
        }

        return $this->success(new ConfigResource($config));
    }

    /** 新建配置；业务键(env.group.key)重复时拒绝。 */
    #[Permission(code: 'common:config:create', name: '创建配置', menuCode: 'common:config')]
    public function store(StoreConfigRequest $request): JsonResponse
    {
        $command = CreateConfigCommand::fromArray($request->validated());
        $env = ConfigEnv::from($command->env);

        // 同环境下 group.key 已存在则视为重复
        if ($this->configService->exists($env, $command->group, $command->key)) {
            return $this->error(SystemErrorCode::DATA_ALREADY_EXISTS, '该环境下的配置键已存在');
        }

        $config = $this->configService->create($command);

        return $this->success(new ConfigResource($config), '创建成功');
    }

    /** 更新配置（env/group/key 不可改）。 */
    #[Permission(code: 'common:config:update', name: '更新配置', menuCode: 'common:config')]
    public function update(UpdateConfigRequest $request, int $id): JsonResponse
    {
        $command = UpdateConfigCommand::fromArray($request->validated());
        $config = $this->configService->update($id, $command);

        return $this->success(new ConfigResource($config), '更新成功');
    }

    /** 删除配置；删除失败（已不存在）返回错误。 */
    #[Permission(code: 'common:config:delete', name: '删除配置', menuCode: 'common:config')]
    public function destroy(int $id): JsonResponse
    {
        $result = $this->configService->delete($id);
        if (! $result) {
            return $this->error(SystemErrorCode::OPERATION_FAILED, '删除失败');
        }

        return $this->success(null, '删除成功');
    }
}
