<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Persistence\Eloquent\Repositories;

use DateMalformedStringException;
use DateTimeImmutable;
use Modules\System\Domain\Entities\Menu;
use Modules\System\Domain\Repositories\MenuRepositoryInterface;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\MenuModel;
use Shared\Domain\Exceptions\BusinessException;

/**
 * 菜单仓储实现
 */
class MenuRepository implements MenuRepositoryInterface
{
    /**
     * 根据 ID 查找菜单
     *
     * @param  int  $id  菜单 ID
     *
     * @throws DateMalformedStringException
     */
    public function findById(int $id): ?Menu
    {
        $model = MenuModel::find($id);

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * 根据编码查找菜单
     *
     * @param  string  $code  菜单编码
     *
     * @throws DateMalformedStringException
     */
    public function findByCode(string $code): ?Menu
    {
        $model = MenuModel::where('code', $code)->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * 根据 ID 数组批量查找菜单
     *
     * @param  array<int>  $ids  菜单 ID 数组
     * @return array<Menu>
     *
     * @throws DateMalformedStringException
     */
    public function findByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $models = MenuModel::whereIn('id', $ids)->orderBy('sort')->get();

        return $models->map(fn ($model) => $this->toEntity($model))->toArray();
    }

    /**
     * 保存菜单（新增或更新）
     *
     * @param  Menu  $menu  菜单实体
     */
    public function save(Menu $menu): Menu
    {
        $data = [
            'parent_id' => $menu->getParentId()->getValue(),
            'code' => $menu->getCode(),
            'name' => $menu->getName(),
            'type' => $menu->getType(),
            'route_name' => $menu->getRouteName(),
            'path' => $menu->getPath(),
            'component' => $menu->getComponent(),
            'redirect' => $menu->getRedirect(),
            'icon' => $menu->getIcon(),
            'right_icon' => $menu->getRightIcon(),
            'enter_transition' => $menu->getEnterTransition(),
            'leave_transition' => $menu->getLeaveTransition(),
            'active_menu' => $menu->getActiveMenu(),
            'is_show' => $menu->getIsShow(),
            'show_parent' => $menu->getShowParent(),
            'is_cache' => $menu->getIsCache(),
            'is_tab' => $menu->getIsTab(),
            'is_affix' => $menu->getIsAffix(),
            'iframe_url' => $menu->getIframeUrl(),
            'iframe_loading' => $menu->getIframeLoading(),
            'sort' => $menu->getSort(),
            'status' => $menu->getStatus()->getValue(),
        ];

        if ($menu->getId() !== null) {
            $model = MenuModel::find($menu->getId()->getValue());
            if ($model === null) {
                throw BusinessException::notFound('菜单不存在，保存失败');
            }

            $model->update($data);
        } else {
            $model = MenuModel::create($data);
            $menu->setId(new MenuId($model->id));
        }

        return $menu;
    }

    /**
     * 删除菜单
     *
     * @param  int  $id  菜单 ID
     */
    public function delete(int $id): bool
    {
        return MenuModel::destroy($id) > 0;
    }

    /**
     * 分页查询菜单列表
     *
     * @param  array<string, mixed>  $filters  过滤条件
     * @param  int  $page  页码
     * @param  int  $perPage  每页数量
     * @return array{data: array<Menu>, total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $query = MenuModel::query();

        if (isset($filters['name'])) {
            $query->where('name', 'like', '%'.$filters['name'].'%');
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['parent_id'])) {
            $query->where('parent_id', $filters['parent_id']);
        }

        $total = $query->count();
        $models = $query->orderBy('sort')
            ->orderBy('id', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $data = $models->map(fn ($model) => $this->toEntity($model))->toArray();

        return ['data' => $data, 'total' => $total];
    }

    /**
     * 获取所有启用的菜单
     *
     * @return array<Menu>
     *
     * @throws DateMalformedStringException
     */
    public function findAllEnabled(): array
    {
        $models = MenuModel::where('status', Status::ENABLED)
            ->orderBy('sort')
            ->get();

        return $models->map(fn ($model) => $this->toEntity($model))->toArray();
    }

    /**
     * 获取菜单树形结构
     *
     * @return array<Menu>
     *
     * @throws DateMalformedStringException
     */
    public function getTree(): array
    {
        $models = MenuModel::where('status', Status::ENABLED)
            ->orderBy('sort')
            ->get();

        $menuMap = [];
        foreach ($models as $model) {
            $menuMap[$model->id] = $this->toEntity($model);
        }

        $tree = [];
        foreach ($menuMap as $menu) {
            $parentId = $menu->getParentId()->getValue();
            if ($parentId === 0) {
                $tree[] = $menu;
            } else {
                if (isset($menuMap[$parentId])) {
                    $menuMap[$parentId]->addChild($menu);
                }
            }
        }

        return $tree;
    }

    /**
     * 检查菜单编码是否存在
     *
     * @param  string  $code  菜单编码
     * @param  int|null  $excludeId  排除的菜单 ID（用于更新时检查）
     */
    public function existsByCode(string $code, ?int $excludeId = null): bool
    {
        $query = MenuModel::where('code', $code);
        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * 检查菜单是否有子菜单
     *
     * @param  int  $id  菜单 ID
     */
    public function hasChildren(int $id): bool
    {
        return MenuModel::where('parent_id', $id)->exists();
    }

    /**
     * 将 Model 转换为 Entity
     *
     * @throws DateMalformedStringException
     */
    private function toEntity(MenuModel $model): Menu
    {
        $menu = new Menu(
            $model->code,
            $model->name,
            new MenuId($model->parent_id),
            $model->type,
            $model->route_name,
            $model->path,
            $model->component,
            $model->redirect,
            $model->icon,
            $model->right_icon,
            $model->enter_transition,
            $model->leave_transition,
            $model->active_menu,
            $model->is_show,
            $model->show_parent,
            $model->is_cache,
            $model->is_tab,
            $model->is_affix,
            $model->iframe_url,
            $model->iframe_loading,
            $model->sort,
            new Status($model->status)
        );

        $menu->setId(new MenuId($model->id));
        $menu->setCreatedAt(new DateTimeImmutable($model->created_at->toDateTimeString()));
        $menu->setUpdatedAt(new DateTimeImmutable($model->updated_at->toDateTimeString()));

        return $menu;
    }
}
