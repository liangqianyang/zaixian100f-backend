<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Persistence\Eloquent\Repositories;

use Modules\System\Domain\Entities\Menu;
use Modules\System\Domain\Repositories\MenuRepositoryInterface;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\MenuModel;
use DateTimeImmutable;

/**
 * 菜单仓储实现
 */
class MenuRepository implements MenuRepositoryInterface
{
    public function findById(int $id): ?Menu
    {
        $model = MenuModel::find($id);
        return $model ? $this->toEntity($model) : null;
    }

    public function findByCode(string $code): ?Menu
    {
        $model = MenuModel::where('code', $code)->first();
        return $model ? $this->toEntity($model) : null;
    }

    public function findByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $models = MenuModel::whereIn('id', $ids)->orderBy('sort')->get();
        return $models->map(fn($model) => $this->toEntity($model))->toArray();
    }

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
            if ($model) {
                $model->update($data);
            }
        } else {
            $model = MenuModel::create($data);
            $menu->setId(new MenuId($model->id));
        }

        return $menu;
    }

    public function delete(int $id): bool
    {
        return MenuModel::destroy($id) > 0;
    }

    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $query = MenuModel::query();

        if (isset($filters['name'])) {
            $query->where('name', 'like', '%' . $filters['name'] . '%');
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

        $data = $models->map(fn($model) => $this->toEntity($model))->toArray();

        return ['data' => $data, 'total' => $total];
    }

    public function findAllEnabled(): array
    {
        $models = MenuModel::where('status', Status::ENABLED)
            ->orderBy('sort')
            ->get();

        return $models->map(fn($model) => $this->toEntity($model))->toArray();
    }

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

    public function existsByCode(string $code, ?int $excludeId = null): bool
    {
        $query = MenuModel::where('code', $code);
        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }
        return $query->exists();
    }

    public function hasChildren(int $id): bool
    {
        return MenuModel::where('parent_id', $id)->exists();
    }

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
