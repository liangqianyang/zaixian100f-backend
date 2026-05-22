<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\System\Application\Commands\CreateMenuCommand;
use Modules\System\Application\Commands\UpdateMenuCommand;
use Modules\System\Application\Services\MenuService;
use Modules\System\Interfaces\Requests\StoreMenuRequest;
use Modules\System\Interfaces\Requests\UpdateMenuRequest;
use Modules\System\Interfaces\Resources\Admin\MenuResource;
use Shared\Domain\Exceptions\ErrorCode\SystemErrorCode;
use Shared\Interfaces\Attributes\Permission;
use Shared\Interfaces\Controllers\Concerns\ResolvesRequestActorInfo;

/**
 * 菜单管理控制器
 */
class MenuController extends BaseController
{
    use ResolvesRequestActorInfo;

    public function __construct(
        private readonly MenuService $menuService
    ) {}

    /**
     * 菜单列表
     */
    #[Permission(code: 'system:menu:list', name: '菜单列表', menuCode: 'system:menu')]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['name', 'code', 'status']);
        $page = (int) $request->input('page', 1);
        $perPage = (int) $request->input('per_page', 15);

        $result = $this->menuService->paginate($filters, $page, $perPage);

        $data = array_map(
            fn ($menu) => new MenuResource($menu),
            $result['data']
        );

        return $this->paginate($data, $result['total'], $page, $perPage);
    }

    /**
     * 菜单树
     */
    #[Permission(code: 'system:menu:tree', name: '菜单树', menuCode: 'system:menu')]
    public function tree(Request $request): JsonResponse
    {
        $tree = $this->menuService->getTree();

        return $this->success(MenuResource::collectionToTreeArray($tree, $request));
    }

    /**
     * 菜单详情
     */
    #[Permission(code: 'system:menu:show', name: '菜单详情', menuCode: 'system:menu')]
    public function show(Request $request, int $id): JsonResponse
    {
        $menu = $this->menuService->findById($id);

        if ($menu === null) {
            return $this->error(SystemErrorCode::DATA_NOT_FOUND, '菜单不存在', httpStatus: 404);
        }

        return $this->success(new MenuResource($menu));
    }

    /**
     * 创建菜单
     */
    #[Permission(code: 'system:menu:create', name: '创建菜单', menuCode: 'system:menu')]
    public function store(StoreMenuRequest $request): JsonResponse
    {
        $menu = $this->menuService->create(
            CreateMenuCommand::fromArray($request->validated()),
            $this->requestActorInfo($request)
        );

        return $this->success(new MenuResource($menu), '创建成功');
    }

    /**
     * 更新菜单
     */
    #[Permission(code: 'system:menu:update', name: '更新菜单', menuCode: 'system:menu')]
    public function update(UpdateMenuRequest $request, int $id): JsonResponse
    {
        $menu = $this->menuService->update(
            $id,
            UpdateMenuCommand::fromArray($request->validated()),
            $this->requestActorInfo($request)
        );

        return $this->success(new MenuResource($menu), '更新成功');
    }

    /**
     * 删除菜单
     */
    #[Permission(code: 'system:menu:delete', name: '删除菜单', menuCode: 'system:menu')]
    public function destroy(Request $request, int $id): JsonResponse
    {
        $result = $this->menuService->delete($id, $this->requestActorInfo($request));

        if (! $result) {
            return $this->error(SystemErrorCode::OPERATION_FAILED, '删除失败');
        }

        return $this->success(null, '删除成功');
    }
}
