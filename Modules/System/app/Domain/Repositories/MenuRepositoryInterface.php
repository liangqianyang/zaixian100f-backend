<?php

declare(strict_types=1);

namespace Modules\System\Domain\Repositories;

use Modules\System\Domain\Entities\Menu;

/**
 * 菜单仓储接口
 */
interface MenuRepositoryInterface
{
    /**
     * 根据ID查找菜单
     */
    public function findById(int $id): ?Menu;

    /**
     * 根据菜单编码查找菜单
     */
    public function findByCode(string $code): ?Menu;

    /**
     * 根据ID列表查找菜单
     *
     * @param  array<int>  $ids
     * @return Menu[]
     */
    public function findByIds(array $ids): array;

    /**
     * 根据菜单 ID 列表查找自身和所有启用父级菜单
     *
     * @param  array<int>  $ids
     * @return Menu[]
     */
    public function findSelfAndAncestorsByIds(array $ids): array;

    /**
     * 保存菜单
     */
    public function save(Menu $menu): Menu;

    /**
     * 删除菜单
     */
    public function delete(int $id): bool;

    /**
     * 分页查询菜单列表
     *
     * @param  array<string, mixed>  $filters
     * @return array{data: Menu[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array;

    /**
     * 获取所有启用的菜单
     *
     * @return Menu[]
     */
    public function findAllEnabled(): array;

    /**
     * 获取菜单树
     *
     * @return Menu[]
     */
    public function getTree(): array;

    /**
     * 检查菜单编码是否存在
     */
    public function existsByCode(string $code, ?int $excludeId = null): bool;

    /**
     * 检查是否有子菜单
     */
    public function hasChildren(int $id): bool;
}
