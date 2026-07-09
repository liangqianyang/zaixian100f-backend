<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Infrastructure\Persistence\Eloquent\Repositories;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\System\Domain\Entities\Menu;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\MenuModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Repositories\MenuRepository;
use Shared\Domain\Exceptions\EntityNotFoundException;
use Tests\TestCase;

class MenuRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private MenuRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new MenuRepository;
    }

    /**
     * 测试：根据ID查找菜单
     */
    public function test_find_by_id(): void
    {
        $model = MenuModel::create([
            'code' => 'test_menu',
            'name' => '测试菜单',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        $result = $this->repository->findById($model->id);

        $this->assertInstanceOf(Menu::class, $result);
        $this->assertEquals('test_menu', $result->getCode());
    }

    /**
     * 测试：根据ID查找菜单 - 不存在
     */
    public function test_find_by_id_returns_null_when_not_found(): void
    {
        $result = $this->repository->findById(99999);

        $this->assertNull($result);
    }

    /**
     * 测试：根据编码查找菜单
     */
    public function test_find_by_code(): void
    {
        MenuModel::create([
            'code' => 'find_code',
            'name' => '查找菜单',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        $result = $this->repository->findByCode('find_code');

        $this->assertInstanceOf(Menu::class, $result);
        $this->assertEquals('find_code', $result->getCode());
    }

    /**
     * 测试：根据ID列表查找菜单
     */
    public function test_find_by_ids(): void
    {
        $menu1 = MenuModel::create([
            'code' => 'menu1',
            'name' => '菜单1',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        $menu2 = MenuModel::create([
            'code' => 'menu2',
            'name' => '菜单2',
            'type' => 1,
            'sort' => 2,
            'status' => 1,
        ]);

        $result = $this->repository->findByIds([$menu1->id, $menu2->id]);

        $this->assertCount(2, $result);
    }

    /**
     * 测试：根据ID列表查找菜单 - 空数组
     */
    public function test_find_by_ids_with_empty_array(): void
    {
        $result = $this->repository->findByIds([]);

        $this->assertEmpty($result);
    }

    public function test_find_self_and_ancestors_by_ids(): void
    {
        $root = MenuModel::create([
            'parent_id' => 0,
            'code' => 'root_menu',
            'name' => '根菜单',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        $parent = MenuModel::create([
            'parent_id' => $root->id,
            'code' => 'parent_menu',
            'name' => '父菜单',
            'type' => 1,
            'sort' => 2,
            'status' => 1,
        ]);

        $child = MenuModel::create([
            'parent_id' => $parent->id,
            'code' => 'child_menu',
            'name' => '子菜单',
            'type' => 1,
            'sort' => 3,
            'status' => 1,
        ]);

        MenuModel::create([
            'parent_id' => 0,
            'code' => 'sibling_menu',
            'name' => '无关菜单',
            'type' => 1,
            'sort' => 4,
            'status' => 1,
        ]);

        $result = $this->repository->findSelfAndAncestorsByIds([$child->id]);
        $codes = array_map(fn (Menu $menu): string => $menu->getCode(), $result);

        $this->assertSame(['root_menu', 'parent_menu', 'child_menu'], $codes);
    }

    /**
     * 测试：保存新菜单
     */
    public function test_save_new_menu(): void
    {
        $menu = new Menu(
            'new_menu',
            '新菜单',
            new MenuId(0),
            Menu::TYPE_MENU,
            '',
            '/new',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            true,
            true,
            false,
            true,
            false,
            '',
            true,
            1,
            new Status(Status::ENABLED)
        );

        $result = $this->repository->save($menu);

        $this->assertNotNull($result->getId());
        $this->assertDatabaseHas('menus', [
            'code' => 'new_menu',
            'name' => '新菜单',
        ]);
    }

    /**
     * 测试：更新已有菜单
     */
    public function test_save_existing_menu(): void
    {
        $model = MenuModel::create([
            'code' => 'update_menu',
            'name' => '原菜单',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        $menu = $this->repository->findById($model->id);
        $menu->setName('新菜单名');

        $this->repository->save($menu);

        $this->assertDatabaseHas('menus', [
            'id' => $model->id,
            'name' => '新菜单名',
        ]);
    }

    public function test_save_existing_menu_throws_when_model_missing(): void
    {
        $menu = new Menu('missing_menu', '已丢失菜单');
        $menu->setId(new MenuId(99999));

        $this->expectException(EntityNotFoundException::class);
        $this->expectExceptionMessage('菜单不存在，保存失败');

        $this->repository->save($menu);
    }

    /**
     * 测试：删除菜单
     */
    public function test_delete_menu(): void
    {
        $model = MenuModel::create([
            'code' => 'delete_menu',
            'name' => '删除菜单',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        $result = $this->repository->delete($model->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('menus', ['id' => $model->id]);
    }

    /**
     * 测试：分页查询
     */
    public function test_paginate(): void
    {
        MenuModel::create([
            'code' => 'menu1',
            'name' => '菜单1',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        MenuModel::create([
            'code' => 'menu2',
            'name' => '菜单2',
            'type' => 1,
            'sort' => 2,
            'status' => 1,
        ]);

        $result = $this->repository->paginate([], 1, 10);

        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('total', $result);
        $this->assertCount(2, $result['data']);
    }

    /**
     * 测试：获取所有启用菜单
     */
    public function test_find_all_enabled(): void
    {
        MenuModel::create([
            'code' => 'enabled_menu',
            'name' => '启用菜单',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        MenuModel::create([
            'code' => 'disabled_menu',
            'name' => '禁用菜单',
            'type' => 1,
            'sort' => 2,
            'status' => 0,
        ]);

        $result = $this->repository->findAllEnabled();

        $this->assertCount(1, $result);
        $this->assertEquals('enabled_menu', $result[0]->getCode());
    }

    /**
     * 测试：获取菜单树
     */
    public function test_get_tree(): void
    {
        $parent = MenuModel::create([
            'parent_id' => 0,
            'code' => 'parent_menu',
            'name' => '父菜单',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        MenuModel::create([
            'parent_id' => $parent->id,
            'code' => 'child_menu',
            'name' => '子菜单',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        $result = $this->repository->getTree();

        $this->assertCount(1, $result);
        $this->assertEquals('parent_menu', $result[0]->getCode());
        $this->assertCount(1, $result[0]->getChildren());
    }

    /**
     * 测试：检查编码是否存在
     */
    public function test_exists_by_code(): void
    {
        MenuModel::create([
            'code' => 'exists_code',
            'name' => '测试菜单',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        $this->assertTrue($this->repository->existsByCode('exists_code'));
        $this->assertFalse($this->repository->existsByCode('not_exists'));
    }

    /**
     * 测试：检查是否有子菜单
     */
    public function test_has_children(): void
    {
        $parent = MenuModel::create([
            'parent_id' => 0,
            'code' => 'parent',
            'name' => '父菜单',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        $noChild = MenuModel::create([
            'parent_id' => 0,
            'code' => 'no_child',
            'name' => '无子菜单',
            'type' => 1,
            'sort' => 2,
            'status' => 1,
        ]);

        MenuModel::create([
            'parent_id' => $parent->id,
            'code' => 'child',
            'name' => '子菜单',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        $this->assertTrue($this->repository->hasChildren($parent->id));
        $this->assertFalse($this->repository->hasChildren($noChild->id));
    }
}
