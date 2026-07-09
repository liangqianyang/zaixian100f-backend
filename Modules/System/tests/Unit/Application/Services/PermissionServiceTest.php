<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Application\Services;

use Modules\System\Application\Commands\CreatePermissionCommand;
use Modules\System\Application\Commands\UpdatePermissionCommand;
use Modules\System\Application\Services\PermissionService;
use Modules\System\Domain\Entities\Menu;
use Modules\System\Domain\Entities\Permission;
use Modules\System\Domain\Repositories\MenuRepositoryInterface;
use Modules\System\Domain\Repositories\PermissionRepositoryInterface;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Tests\Support\FakeTransactionManager;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\NullLogger;
use Shared\Application\Services\OperationLogService;
use Shared\Domain\Exceptions\DuplicateEntityException;
use Shared\Domain\Exceptions\EntityNotFoundException;
use Shared\Domain\Repositories\OperationLogRepositoryInterface;
use Tests\TestCase;

class PermissionServiceTest extends TestCase
{
    private PermissionService $service;

    private PermissionRepositoryInterface&MockObject $repository;

    private MenuRepositoryInterface&MockObject $menuRepository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = $this->createMock(PermissionRepositoryInterface::class);
        $this->menuRepository = $this->createMock(MenuRepositoryInterface::class);
        $this->service = new PermissionService(
            $this->repository,
            $this->menuRepository,
            new FakeTransactionManager,
            new OperationLogService($this->createMock(OperationLogRepositoryInterface::class), new NullLogger)
        );
    }

    /**
     * 测试：创建权限成功
     */
    public function test_create_permission_successfully(): void
    {
        $data = [
            'name' => '用户列表',
            'code' => 'system:user:list',
            'menu_id' => 1,
            'type' => Permission::TYPE_API,
            'status' => Status::ENABLED,
        ];

        $this->repository->method('existsByCode')->willReturn(false);
        $this->repository->method('save')->willReturnCallback(function (Permission $permission) {
            return $permission;
        });

        $result = $this->service->create(CreatePermissionCommand::fromArray($data));

        $this->assertInstanceOf(Permission::class, $result);
        $this->assertEquals('用户列表', $result->getName());
        $this->assertEquals('system:user:list', $result->getCode());
    }

    /**
     * 测试：创建权限失败 - 编码已存在
     */
    public function test_create_permission_fails_when_code_exists(): void
    {
        $this->repository->method('existsByCode')->willReturn(true);

        $this->expectException(DuplicateEntityException::class);
        $this->expectExceptionMessage('权限编码已存在');

        $this->service->create(CreatePermissionCommand::fromArray([
            'name' => '测试权限',
            'code' => 'existing:code',
        ]));
    }

    /**
     * 测试：更新权限成功
     */
    public function test_update_permission_successfully(): void
    {
        $existingPermission = new Permission(
            '原权限',
            'old:code',
            new MenuId(1),
            '',
            Permission::TYPE_API,
            '',
            '',
            0,
            new Status(Status::ENABLED)
        );

        $this->repository->method('findById')->willReturn($existingPermission);
        $this->repository->method('existsByCode')->willReturn(false);
        $this->repository->method('save')->willReturnCallback(function (Permission $permission) {
            return $permission;
        });

        $result = $this->service->update(1, UpdatePermissionCommand::fromArray([
            'name' => '新权限名',
            'code' => 'new:code',
        ]));

        $this->assertEquals('新权限名', $result->getName());
        $this->assertEquals('new:code', $result->getCode());
    }

    /**
     * 测试：更新权限失败 - 权限不存在
     */
    public function test_update_permission_fails_when_not_found(): void
    {
        $this->repository->method('findById')->willReturn(null);

        $this->expectException(EntityNotFoundException::class);
        $this->expectExceptionMessage('权限不存在');

        $this->service->update(999, UpdatePermissionCommand::fromArray(['name' => '测试']));
    }

    /**
     * 测试：更新权限失败 - 编码已存在
     */
    public function test_update_permission_fails_when_code_exists(): void
    {
        $existingPermission = new Permission(
            '原权限',
            'old:code',
            new MenuId(1),
            '',
            Permission::TYPE_API,
            '',
            '',
            0,
            new Status(Status::ENABLED)
        );

        $this->repository->method('findById')->willReturn($existingPermission);
        $this->repository->method('existsByCode')->willReturn(true);

        $this->expectException(DuplicateEntityException::class);
        $this->expectExceptionMessage('权限编码已存在');

        $this->service->update(1, UpdatePermissionCommand::fromArray(['code' => 'duplicate:code']));
    }

    /**
     * 测试：删除权限成功
     */
    public function test_delete_permission_successfully(): void
    {
        $permission = new Permission(
            '待删除权限',
            'delete:permission',
            new MenuId(1),
            '',
            Permission::TYPE_API,
            '',
            '',
            0,
            new Status(Status::ENABLED)
        );

        $this->repository->method('findById')->willReturn($permission);
        $this->repository->method('delete')->willReturn(true);

        $result = $this->service->delete(1);

        $this->assertTrue($result);
    }

    /**
     * 测试：根据ID获取权限
     */
    public function test_find_by_id(): void
    {
        $permission = new Permission(
            '测试权限',
            'test:code',
            new MenuId(1),
            '',
            Permission::TYPE_API,
            '',
            '',
            0,
            new Status(Status::ENABLED)
        );

        $this->repository->method('findById')->willReturn($permission);

        $result = $this->service->findById(1);

        $this->assertInstanceOf(Permission::class, $result);
        $this->assertEquals('test:code', $result->getCode());
    }

    /**
     * 测试：根据ID获取权限 - 不存在
     */
    public function test_find_by_id_returns_null_when_not_found(): void
    {
        $this->repository->method('findById')->willReturn(null);

        $result = $this->service->findById(999);

        $this->assertNull($result);
    }

    /**
     * 测试：分页查询权限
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

    /**
     * 测试：分页查询权限并附带菜单名称缓存
     */
    public function test_paginate_with_menu_names(): void
    {
        $permission = new Permission(
            '权限1',
            'permission:1',
            new MenuId(1),
            '',
            Permission::TYPE_API,
            '',
            '',
            0,
            new Status(Status::ENABLED)
        );

        $menu = new Menu('system:permission', '权限管理');
        $menu->setId(new MenuId(1));

        $this->repository->method('paginate')->willReturn([
            'data' => [$permission],
            'total' => 1,
        ]);

        $this->menuRepository->expects($this->once())
            ->method('findByIds')
            ->with([1])
            ->willReturn([$menu]);

        $result = $this->service->paginateWithMenuNames([], 1, 15);

        $this->assertSame(1, $result['total']);
        $this->assertSame('权限管理', $result['menu_name_cache'][1]);
    }

    /**
     * 测试：获取所有启用的权限
     */
    public function test_find_all_enabled(): void
    {
        $permissions = [
            new Permission(
                '权限1',
                'permission:1',
                new MenuId(1),
                '',
                Permission::TYPE_API,
                '',
                '',
                0,
                new Status(Status::ENABLED)
            ),
        ];

        $this->repository->method('findAllEnabled')->willReturn($permissions);

        $result = $this->service->findAllEnabled();

        $this->assertCount(1, $result);
        $this->assertEquals('permission:1', $result[0]->getCode());
    }
}
