<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Application\Services;

use Tests\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Modules\System\Application\Services\PermissionService;
use Modules\System\Domain\Entities\Permission;
use Modules\System\Domain\Repositories\PermissionRepositoryInterface;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\Status;

class PermissionServiceTest extends TestCase
{
    private PermissionService $service;
    private PermissionRepositoryInterface&MockObject $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = $this->createMock(PermissionRepositoryInterface::class);
        $this->service = new PermissionService($this->repository);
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

        $result = $this->service->create($data);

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

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('权限编码已存在');

        $this->service->create([
            'name' => '测试权限',
            'code' => 'existing:code',
        ]);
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

        $result = $this->service->update(1, [
            'name' => '新权限名',
            'code' => 'new:code',
        ]);

        $this->assertEquals('新权限名', $result->getName());
        $this->assertEquals('new:code', $result->getCode());
    }

    /**
     * 测试：更新权限失败 - 权限不存在
     */
    public function test_update_permission_fails_when_not_found(): void
    {
        $this->repository->method('findById')->willReturn(null);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('权限不存在');

        $this->service->update(999, ['name' => '测试']);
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

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('权限编码已存在');

        $this->service->update(1, ['code' => 'duplicate:code']);
    }

    /**
     * 测试：删除权限成功
     */
    public function test_delete_permission_successfully(): void
    {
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
