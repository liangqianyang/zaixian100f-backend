<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Application\Services;

use Modules\System\Application\Commands\CreateMenuCommand;
use Modules\System\Application\Commands\UpdateMenuCommand;
use Modules\System\Application\Services\MenuService;
use Modules\System\Domain\Entities\Menu;
use Modules\System\Domain\Repositories\MenuRepositoryInterface;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Tests\Support\FakeTransactionManager;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\NullLogger;
use Shared\Application\Services\OperationLogService;
use Shared\Domain\Exceptions\DuplicateEntityException;
use Shared\Domain\Exceptions\EntityNotFoundException;
use Shared\Domain\Exceptions\WarningException;
use Shared\Domain\Repositories\OperationLogRepositoryInterface;
use Tests\TestCase;

class MenuServiceTest extends TestCase
{
    private MenuService $service;

    private MenuRepositoryInterface&MockObject $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = $this->createMock(MenuRepositoryInterface::class);
        $this->service = new MenuService(
            $this->repository,
            new FakeTransactionManager,
            new OperationLogService($this->createMock(OperationLogRepositoryInterface::class), new NullLogger)
        );
    }

    /**
     * 测试：创建菜单成功
     */
    public function test_create_menu_successfully(): void
    {
        $data = [
            'code' => 'system_user',
            'name' => '用户管理',
            'parent_id' => 0,
            'type' => Menu::TYPE_MENU,
            'sort' => 1,
            'status' => Status::ENABLED,
        ];

        $this->repository->method('existsByCode')->willReturn(false);
        $this->repository->method('save')->willReturnCallback(function (Menu $menu) {
            return $menu;
        });

        $result = $this->service->create(CreateMenuCommand::fromArray($data));

        $this->assertInstanceOf(Menu::class, $result);
        $this->assertEquals('system_user', $result->getCode());
        $this->assertEquals('用户管理', $result->getName());
    }

    /**
     * 测试：创建菜单失败 - 编码已存在
     */
    public function test_create_menu_fails_when_code_exists(): void
    {
        $this->repository->method('existsByCode')->willReturn(true);

        $this->expectException(DuplicateEntityException::class);
        $this->expectExceptionMessage('菜单编码已存在');

        $this->service->create(CreateMenuCommand::fromArray([
            'code' => 'existing_code',
            'name' => '测试菜单',
        ]));
    }

    /**
     * 测试：更新菜单成功
     */
    public function test_update_menu_successfully(): void
    {
        $existingMenu = new Menu(
            'old_code',
            '原菜单',
            new MenuId(0),
            Menu::TYPE_MENU,
            '',
            '/old',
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

        $this->repository->method('findById')->willReturn($existingMenu);
        $this->repository->method('existsByCode')->willReturn(false);
        $this->repository->method('save')->willReturnCallback(function (Menu $menu) {
            return $menu;
        });

        $result = $this->service->update(1, UpdateMenuCommand::fromArray([
            'name' => '新菜单名',
            'code' => 'new_code',
            'path' => '/new',
        ]));

        $this->assertEquals('新菜单名', $result->getName());
        $this->assertEquals('new_code', $result->getCode());
        $this->assertEquals('/new', $result->getPath());
    }

    /**
     * 测试：更新菜单失败 - 菜单不存在
     */
    public function test_update_menu_fails_when_not_found(): void
    {
        $this->repository->method('findById')->willReturn(null);

        $this->expectException(EntityNotFoundException::class);
        $this->expectExceptionMessage('菜单不存在');

        $this->service->update(999, UpdateMenuCommand::fromArray(['name' => '测试']));
    }

    /**
     * 测试：更新菜单失败 - 编码已存在
     */
    public function test_update_menu_fails_when_code_exists(): void
    {
        $existingMenu = new Menu(
            'old_code',
            '原菜单',
            new MenuId(0),
            Menu::TYPE_MENU,
            '',
            '',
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

        $this->repository->method('findById')->willReturn($existingMenu);
        $this->repository->method('existsByCode')->willReturn(true);

        $this->expectException(DuplicateEntityException::class);
        $this->expectExceptionMessage('菜单编码已存在');

        $this->service->update(1, UpdateMenuCommand::fromArray(['code' => 'duplicate_code']));
    }

    /**
     * 测试：删除菜单成功
     */
    public function test_delete_menu_successfully(): void
    {
        $menu = new Menu('delete_menu', '待删除菜单');
        $menu->setId(new MenuId(1));

        $this->repository->method('findById')->willReturn($menu);
        $this->repository->method('hasChildren')->willReturn(false);
        $this->repository->method('delete')->willReturn(true);

        $result = $this->service->delete(1);

        $this->assertTrue($result);
    }

    /**
     * 测试：删除菜单失败 - 有子菜单
     */
    public function test_delete_menu_fails_when_has_children(): void
    {
        $menu = new Menu('parent_menu', '父菜单');
        $menu->setId(new MenuId(1));

        $this->repository->method('findById')->willReturn($menu);
        $this->repository->method('hasChildren')->willReturn(true);

        $this->expectException(WarningException::class);
        $this->expectExceptionMessage('该菜单下有子菜单，无法删除');

        $this->service->delete(1);
    }

    /**
     * 测试：根据ID获取菜单
     */
    public function test_find_by_id(): void
    {
        $menu = new Menu(
            'test_code',
            '测试菜单',
            new MenuId(0),
            Menu::TYPE_MENU,
            '',
            '',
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

        $this->repository->method('findById')->willReturn($menu);

        $result = $this->service->findById(1);

        $this->assertInstanceOf(Menu::class, $result);
        $this->assertEquals('test_code', $result->getCode());
    }

    /**
     * 测试：根据ID获取菜单 - 不存在
     */
    public function test_find_by_id_returns_null_when_not_found(): void
    {
        $this->repository->method('findById')->willReturn(null);

        $result = $this->service->findById(999);

        $this->assertNull($result);
    }

    /**
     * 测试：获取菜单树
     */
    public function test_get_tree(): void
    {
        $menus = [
            new Menu(
                'parent_menu',
                '父菜单',
                new MenuId(0),
                Menu::TYPE_MENU,
                '',
                '',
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
            ),
        ];

        $this->repository->method('getTree')->willReturn($menus);

        $result = $this->service->getTree();

        $this->assertCount(1, $result);
        $this->assertEquals('parent_menu', $result[0]->getCode());
    }

    /**
     * 测试：分页查询菜单
     */
    public function test_paginate(): void
    {
        $this->repository->method('paginate')->willReturn([
            'data' => [],
            'total' => 0,
        ]);

        $result = $this->service->paginate(['name' => '测试'], 1, 15);

        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('total', $result);
    }
}
