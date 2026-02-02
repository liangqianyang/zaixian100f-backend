<?php

declare(strict_types=1);

namespace App\Application\System\Services;

use App\Domain\System\Entities\Menu;
use App\Domain\System\Repositories\MenuRepositoryInterface;
use App\Domain\System\ValueObjects\MenuId;
use App\Domain\System\ValueObjects\Status;

/**
 * 菜单应用服务
 */
class MenuService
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
            $data['path'] ?? '',
            $data['component'] ?? '',
            $data['icon'] ?? '',
            $data['sort'] ?? 0,
            $data['type'] ?? Menu::TYPE_MENU,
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

        if (isset($data['path'])) {
            $menu->setPath($data['path']);
        }

        if (isset($data['component'])) {
            $menu->setComponent($data['component']);
        }

        if (isset($data['icon'])) {
            $menu->setIcon($data['icon']);
        }

        if (isset($data['sort'])) {
            $menu->setSort($data['sort']);
        }

        if (isset($data['type'])) {
            $menu->setType($data['type']);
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
