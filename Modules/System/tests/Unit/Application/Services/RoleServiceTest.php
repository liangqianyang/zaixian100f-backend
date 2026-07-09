<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Application\Services;

use Modules\System\Application\Commands\CreateRoleCommand;
use Modules\System\Application\Commands\UpdateRoleCommand;
use Modules\System\Application\Ports\Outbound\PolicySynchronizerInterface;
use Modules\System\Application\Services\RoleService;
use Modules\System\Domain\Entities\Role;
use Modules\System\Domain\Repositories\RoleRepositoryInterface;
use Modules\System\Domain\ValueObjects\RoleId;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Tests\Support\FakeTransactionManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Shared\Application\Services\OperationLogService;
use Shared\Domain\Exceptions\EntityNotFoundException;
use Shared\Domain\Repositories\OperationLogRepositoryInterface;

class RoleServiceTest extends TestCase
{
    private RoleRepositoryInterface&MockObject $repository;

    private PolicySynchronizerInterface&MockObject $policySynchronizer;

    private RoleService $service;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(RoleRepositoryInterface::class);
        $this->policySynchronizer = $this->createMock(PolicySynchronizerInterface::class);
        $this->service = new RoleService(
            $this->repository,
            $this->policySynchronizer,
            new FakeTransactionManager,
            new OperationLogService($this->createMock(OperationLogRepositoryInterface::class), new NullLogger)
        );
    }

    /**
     * 测试：创建角色成功
     */
    public function test_create_role_successfully(): void
    {
        $data = [
            'name' => '管理员',
            'description' => '系统管理员角色',
            'sort' => 1,
        ];

        $savedRole = new Role('管理员', '系统管理员角色', 1);
        $savedRole->setId(new RoleId(1));

        $this->repository->expects($this->once())
            ->method('save')
            ->willReturn($savedRole);

        $result = $this->service->create(CreateRoleCommand::fromArray($data));

        $this->assertEquals('管理员', $result->getName());
        $this->assertEquals('系统管理员角色', $result->getDescription());
    }

    /**
     * 测试：创建角色并分配权限
     */
    public function test_create_role_with_permissions(): void
    {
        $data = [
            'name' => '管理员',
            'permission_ids' => [1, 2, 3],
        ];

        $savedRole = new Role('管理员');
        $savedRole->setId(new RoleId(1));
        $this->repository->method('save')->willReturn($savedRole);

        $this->repository->expects($this->once())
            ->method('assignPermissions')
            ->with(1, [1, 2, 3]);

        $this->policySynchronizer->expects($this->once())
            ->method('syncRolePermissions')
            ->with(1, [1, 2, 3]);

        $this->service->create(CreateRoleCommand::fromArray($data));
    }

    /**
     * 测试：更新角色成功
     */
    public function test_update_role_successfully(): void
    {
        $existingRole = new Role('原角色名');
        $existingRole->setId(new RoleId(1));

        $this->repository->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($existingRole);

        $this->repository->method('save')->willReturnCallback(fn (Role $role): Role => $role);

        $result = $this->service->update(1, UpdateRoleCommand::fromArray([
            'name' => '新角色名',
            'description' => '新描述',
            'sort' => 10,
        ]));

        $this->assertEquals('新角色名', $result->getName());
        $this->assertEquals('新描述', $result->getDescription());
        $this->assertEquals(10, $result->getSort());
    }

    /**
     * 测试：更新不存在的角色抛出异常
     */
    public function test_update_non_existent_role_throws_exception(): void
    {
        $this->repository->expects($this->once())
            ->method('findById')
            ->with(999)
            ->willReturn(null);

        $this->expectException(EntityNotFoundException::class);
        $this->expectExceptionMessage('角色不存在');

        $this->service->update(999, UpdateRoleCommand::fromArray(['name' => '新名称']));
    }

    /**
     * 测试：更新角色状态
     */
    public function test_update_role_status(): void
    {
        $existingRole = new Role('管理员');
        $existingRole->setId(new RoleId(1));

        $this->repository->method('findById')->willReturn($existingRole);
        $this->repository->method('save')->willReturnCallback(fn (Role $role): Role => $role);

        $result = $this->service->update(1, UpdateRoleCommand::fromArray(['status' => Status::DISABLED]));

        $this->assertFalse($result->isEnabled());
    }

    /**
     * 测试：删除角色
     */
    public function test_delete_role(): void
    {
        $role = new Role('待删除角色');
        $role->setId(new RoleId(1));

        $this->repository->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($role);

        $this->policySynchronizer->expects($this->once())
            ->method('clearRolePermissions')
            ->with(1);

        $this->repository->expects($this->once())
            ->method('delete')
            ->with(1)
            ->willReturn(true);

        $result = $this->service->delete(1);

        $this->assertTrue($result);
    }

    /**
     * 测试：删除角色时清除 Casbin 策略
     */
    public function test_delete_role_clears_casbin_policies(): void
    {
        $role = new Role('待删除角色');
        $role->setId(new RoleId(1));

        $this->repository->method('findById')->willReturn($role);

        $this->policySynchronizer->expects($this->once())
            ->method('clearRolePermissions')
            ->with(1);

        $this->repository->method('delete')->willReturn(true);

        $this->service->delete(1);
    }

    /**
     * 测试：获取角色详情
     */
    public function test_find_by_id(): void
    {
        $role = new Role('管理员');
        $role->setId(new RoleId(1));

        $this->repository->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($role);

        $result = $this->service->findById(1);

        $this->assertNotNull($result);
        $this->assertEquals('管理员', $result->getName());
    }

    /**
     * 测试：分页查询角色
     */
    public function test_paginate_roles(): void
    {
        $role = new Role('管理员');
        $expectedResult = [
            'data' => [$role],
            'total' => 1,
        ];

        $this->repository->expects($this->once())
            ->method('paginate')
            ->with([], 1, 15)
            ->willReturn($expectedResult);

        $result = $this->service->paginate([], 1, 15);

        $this->assertCount(1, $result['data']);
        $this->assertEquals(1, $result['total']);
    }

    /**
     * 测试：获取所有启用的角色
     */
    public function test_find_all_enabled(): void
    {
        $roles = [
            new Role('管理员'),
            new Role('编辑'),
        ];

        $this->repository->expects($this->once())
            ->method('findAllEnabled')
            ->willReturn($roles);

        $result = $this->service->findAllEnabled();

        $this->assertCount(2, $result);
    }
}
