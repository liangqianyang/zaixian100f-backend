<?php

declare(strict_types=1);

namespace Modules\System\Application\Services;

use Modules\System\Domain\Entities\Menu;
use Modules\System\Domain\Repositories\MenuRepositoryInterface;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\Status;

/**
 * 菜单应用服务
 */
readonly class MenuService
{
    public function __construct(
        private MenuRepositoryInterface $menuRepository
    ) {
    }

    /**
     * 创建菜单
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): Menu
    {
        if ($this->menuRepository->existsByCode($data['code'])) {
            throw new \InvalidArgumentException('菜单编码已存在');
        }

        $menu = new Menu(
            $data['code'],
            $data['name'],
            new MenuId($data['parent_id'] ?? 0),
            $data['type'] ?? Menu::TYPE_MENU,
            $data['route_name'] ?? '',
            $data['path'] ?? '',
            $data['component'] ?? '',
            $data['redirect'] ?? '',
            $data['icon'] ?? '',
            $data['right_icon'] ?? '',
            $data['enter_transition'] ?? '',
            $data['leave_transition'] ?? '',
            $data['active_menu'] ?? '',
            $data['is_show'] ?? true,
            $data['show_parent'] ?? true,
            $data['is_cache'] ?? false,
            $data['is_tab'] ?? true,
            $data['is_affix'] ?? false,
            $data['iframe_url'] ?? '',
            $data['iframe_loading'] ?? true,
            $data['sort'] ?? 99,
            new Status($data['status'] ?? Status::ENABLED)
        );

        return $this->menuRepository->save($menu);
    }

    /**
     * 更新菜单
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): Menu
    {
        $menu = $this->menuRepository->findById($id);
        if ($menu === null) {
            throw new \InvalidArgumentException('菜单不存在');
        }

        if (isset($data['code']) && $this->menuRepository->existsByCode($data['code'], $id)) {
            throw new \InvalidArgumentException('菜单编码已存在');
        }

        if (isset($data['code'])) {
            $menu->setCode($data['code']);
        }

        if (isset($data['name'])) {
            $menu->setName($data['name']);
        }

        if (isset($data['parent_id'])) {
            $menu->setParentId(new MenuId($data['parent_id']));
        }

        if (isset($data['type'])) {
            $menu->setType($data['type']);
        }

        if (isset($data['route_name'])) {
            $menu->setRouteName($data['route_name']);
        }

        if (isset($data['path'])) {
            $menu->setPath($data['path']);
        }

        if (isset($data['component'])) {
            $menu->setComponent($data['component']);
        }

        if (isset($data['redirect'])) {
            $menu->setRedirect($data['redirect']);
        }

        if (isset($data['icon'])) {
            $menu->setIcon($data['icon']);
        }

        if (isset($data['right_icon'])) {
            $menu->setRightIcon($data['right_icon']);
        }

        if (isset($data['enter_transition'])) {
            $menu->setEnterTransition($data['enter_transition']);
        }

        if (isset($data['leave_transition'])) {
            $menu->setLeaveTransition($data['leave_transition']);
        }

        if (isset($data['active_menu'])) {
            $menu->setActiveMenu($data['active_menu']);
        }

        if (array_key_exists('is_show', $data)) {
            $menu->setIsShow((bool) $data['is_show']);
        }

        if (array_key_exists('show_parent', $data)) {
            $menu->setShowParent((bool) $data['show_parent']);
        }

        if (array_key_exists('is_cache', $data)) {
            $menu->setIsCache((bool) $data['is_cache']);
        }

        if (array_key_exists('is_tab', $data)) {
            $menu->setIsTab((bool) $data['is_tab']);
        }

        if (array_key_exists('is_affix', $data)) {
            $menu->setIsAffix((bool) $data['is_affix']);
        }

        if (isset($data['iframe_url'])) {
            $menu->setIframeUrl($data['iframe_url']);
        }

        if (array_key_exists('iframe_loading', $data)) {
            $menu->setIframeLoading((bool) $data['iframe_loading']);
        }

        if (isset($data['sort'])) {
            $menu->setSort($data['sort']);
        }

        if (isset($data['status'])) {
            if ($data['status'] === Status::ENABLED) {
                $menu->enable();
            } else {
                $menu->disable();
            }
        }

        return $this->menuRepository->save($menu);
    }

    /**
     * 删除菜单
     */
    public function delete(int $id): bool
    {
        if ($this->menuRepository->hasChildren($id)) {
            throw new \InvalidArgumentException('该菜单下有子菜单，无法删除');
        }

        return $this->menuRepository->delete($id);
    }

    /**
     * 获取菜单详情
     */
    public function findById(int $id): ?Menu
    {
        return $this->menuRepository->findById($id);
    }

    /**
     * 获取菜单树
     *
     * @return Menu[]
     */
    public function getTree(): array
    {
        return $this->menuRepository->getTree();
    }

    /**
     * 分页查询菜单
     *
     * @param array<string, mixed> $filters
     * @return array{data: Menu[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        return $this->menuRepository->paginate($filters, $page, $perPage);
    }
}
