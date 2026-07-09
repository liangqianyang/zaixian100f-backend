<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Application\Services;

use Modules\System\Application\Commands\CreateAdminUserCommand;
use Modules\System\Application\Commands\UpdateAdminUserCommand;
use Modules\System\Application\Ports\Outbound\PolicySynchronizerInterface;
use Modules\System\Application\Services\AdminUserService;
use Modules\System\Domain\Entities\AdminUser;
use Modules\System\Domain\Repositories\AdminUserRepositoryInterface;
use Modules\System\Domain\ValueObjects\Password;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Domain\ValueObjects\UserId;
use Modules\System\Tests\Support\FakePasswordHasher;
use Modules\System\Tests\Support\FakeTransactionManager;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\NullLogger;
use Shared\Application\Services\OperationLogService;
use Shared\Domain\Exceptions\DuplicateEntityException;
use Shared\Domain\Exceptions\EntityNotFoundException;
use Shared\Domain\Repositories\OperationLogRepositoryInterface;
use Tests\TestCase;

class AdminUserServiceTest extends TestCase
{
    private AdminUserRepositoryInterface&MockObject $repository;

    private PolicySynchronizerInterface&MockObject $policySynchronizer;

    private FakePasswordHasher $passwordHasher;

    private AdminUserService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = $this->createMock(AdminUserRepositoryInterface::class);
        $this->policySynchronizer = $this->createMock(PolicySynchronizerInterface::class);
        $this->passwordHasher = new FakePasswordHasher;
        $this->service = new AdminUserService(
            $this->repository,
            $this->policySynchronizer,
            $this->passwordHasher,
            new FakeTransactionManager,
            new OperationLogService($this->createMock(OperationLogRepositoryInterface::class), new NullLogger)
        );
    }

    /**
     * 测试：创建用户成功
     */
    public function test_create_user_successfully(): void
    {
        $data = [
            'username' => 'testuser',
            'password' => 'password123',
            'realname' => '测试用户',
            'email' => 'test@example.com',
            'phone' => '13800138000',
        ];

        $this->repository->expects($this->once())
            ->method('existsByUsername')
            ->with('testuser')
            ->willReturn(false);

        $savedUser = new AdminUser(
            'testuser',
            Password::fromPlainText('password123', $this->passwordHasher),
            '测试用户'
        );
        $savedUser->setId(new UserId(1));

        $this->repository->expects($this->once())
            ->method('save')
            ->willReturn($savedUser);

        $result = $this->service->create(CreateAdminUserCommand::fromArray($data));

        $this->assertEquals('testuser', $result->getUsername());
        $this->assertEquals('测试用户', $result->getRealname());
    }

    /**
     * 测试：创建用户时用户名已存在抛出异常
     */
    public function test_create_user_throws_exception_when_username_exists(): void
    {
        $data = [
            'username' => 'existinguser',
            'password' => 'password123',
        ];

        $this->repository->expects($this->once())
            ->method('existsByUsername')
            ->with('existinguser')
            ->willReturn(true);

        $this->expectException(DuplicateEntityException::class);
        $this->expectExceptionMessage('用户名已存在');

        $this->service->create(CreateAdminUserCommand::fromArray($data));
    }

    /**
     * 测试：创建用户并分配角色
     */
    public function test_create_user_with_roles(): void
    {
        $data = [
            'username' => 'testuser',
            'password' => 'password123',
            'role_ids' => [1, 2],
        ];

        $this->repository->method('existsByUsername')->willReturn(false);

        $savedUser = new AdminUser('testuser', Password::fromPlainText('password123', $this->passwordHasher));
        $savedUser->setId(new UserId(1));
        $this->repository->method('save')->willReturn($savedUser);

        $this->repository->expects($this->once())
            ->method('assignRoles')
            ->with(1, [1, 2]);

        $this->policySynchronizer->expects($this->once())
            ->method('syncUserRoles')
            ->with(1, [1, 2]);

        $this->service->create(CreateAdminUserCommand::fromArray($data));
    }

    /**
     * 测试：更新用户成功
     */
    public function test_update_user_successfully(): void
    {
        $existingUser = new AdminUser('testuser', Password::fromPlainText('password123', $this->passwordHasher));
        $existingUser->setId(new UserId(1));

        $this->repository->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($existingUser);

        $this->repository->method('existsByUsername')->willReturn(false);
        $this->repository->method('save')->willReturnCallback(fn (AdminUser $user): AdminUser => $user);

        $result = $this->service->update(1, UpdateAdminUserCommand::fromArray([
            'realname' => '新名称',
            'email' => 'new@example.com',
        ]));

        $this->assertEquals('新名称', $result->getRealname());
    }

    /**
     * 测试：更新不存在的用户抛出异常
     */
    public function test_update_non_existent_user_throws_exception(): void
    {
        $this->repository->expects($this->once())
            ->method('findById')
            ->with(999)
            ->willReturn(null);

        $this->expectException(EntityNotFoundException::class);
        $this->expectExceptionMessage('用户不存在');

        $this->service->update(999, UpdateAdminUserCommand::fromArray(['realname' => '新名称']));
    }

    /**
     * 测试：更新用户时用户名冲突抛出异常
     */
    public function test_update_user_throws_exception_when_username_conflict(): void
    {
        $existingUser = new AdminUser('testuser', Password::fromPlainText('password123', $this->passwordHasher));
        $existingUser->setId(new UserId(1));

        $this->repository->method('findById')->willReturn($existingUser);
        $this->repository->method('existsByUsername')
            ->with('conflictuser', 1)
            ->willReturn(true);

        $this->expectException(DuplicateEntityException::class);
        $this->expectExceptionMessage('用户名已存在');

        $this->service->update(1, UpdateAdminUserCommand::fromArray(['username' => 'conflictuser']));
    }

    /**
     * 测试：更新用户状态
     */
    public function test_update_user_status(): void
    {
        $existingUser = new AdminUser('testuser', Password::fromPlainText('password123', $this->passwordHasher));
        $existingUser->setId(new UserId(1));

        $this->repository->method('findById')->willReturn($existingUser);
        $this->repository->method('save')->willReturnCallback(fn (AdminUser $user): AdminUser => $user);

        $result = $this->service->update(1, UpdateAdminUserCommand::fromArray(['status' => Status::DISABLED]));

        $this->assertFalse($result->isEnabled());
    }

    /**
     * 测试：删除用户
     */
    public function test_delete_user(): void
    {
        $user = new AdminUser('deleteuser', Password::fromPlainText('password123', $this->passwordHasher));
        $user->setId(new UserId(1));

        $this->repository->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($user);

        $this->policySynchronizer->expects($this->once())
            ->method('clearUserRoles')
            ->with(1);

        $this->repository->expects($this->once())
            ->method('delete')
            ->with(1)
            ->willReturn(true);

        $result = $this->service->delete(1);

        $this->assertTrue($result);
    }

    /**
     * 测试：获取用户详情
     */
    public function test_find_by_id(): void
    {
        $user = new AdminUser('testuser', Password::fromPlainText('password123', $this->passwordHasher));
        $user->setId(new UserId(1));

        $this->repository->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($user);

        $result = $this->service->findById(1);

        $this->assertNotNull($result);
        $this->assertEquals('testuser', $result->getUsername());
    }

    /**
     * 测试：获取不存在的用户返回 null
     */
    public function test_find_by_id_returns_null_for_non_existent(): void
    {
        $this->repository->expects($this->once())
            ->method('findById')
            ->with(999)
            ->willReturn(null);

        $result = $this->service->findById(999);

        $this->assertNull($result);
    }

    /**
     * 测试：分页查询用户
     */
    public function test_paginate_users(): void
    {
        $user = new AdminUser('testuser', Password::fromPlainText('password123', $this->passwordHasher));
        $expectedResult = [
            'data' => [$user],
            'total' => 1,
        ];

        $this->repository->expects($this->once())
            ->method('paginate')
            ->with(['status' => 1], 1, 15)
            ->willReturn($expectedResult);

        $result = $this->service->paginate(['status' => 1], 1, 15);

        $this->assertCount(1, $result['data']);
        $this->assertEquals(1, $result['total']);
    }
}
