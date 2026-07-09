<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Infrastructure\Persistence\Eloquent\Repositories;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\System\Domain\Entities\AdminUser;
use Modules\System\Domain\ValueObjects\Email;
use Modules\System\Domain\ValueObjects\Password;
use Modules\System\Domain\ValueObjects\Phone;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Domain\ValueObjects\UserId;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\AdminUserModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\RoleModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Repositories\AdminUserRepository;
use Modules\System\Tests\Support\FakePasswordHasher;
use Shared\Domain\Exceptions\EntityNotFoundException;
use Tests\TestCase;

class AdminUserRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private AdminUserRepository $repository;

    private FakePasswordHasher $passwordHasher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new AdminUserRepository;
        $this->passwordHasher = new FakePasswordHasher;
    }

    /**
     * 测试：根据ID查找用户
     */
    public function test_find_by_id(): void
    {
        $model = AdminUserModel::create([
            'username' => 'testuser',
            'password' => bcrypt('password'),
            'realname' => '测试用户',
            'status' => 1,
        ]);

        $result = $this->repository->findById($model->id);

        $this->assertInstanceOf(AdminUser::class, $result);
        $this->assertEquals('testuser', $result->getUsername());
    }

    /**
     * 测试：根据ID查找用户 - 不存在
     */
    public function test_find_by_id_returns_null_when_not_found(): void
    {
        $result = $this->repository->findById(99999);

        $this->assertNull($result);
    }

    /**
     * 测试：根据用户名查找用户
     */
    public function test_find_by_username(): void
    {
        AdminUserModel::create([
            'username' => 'findme',
            'password' => bcrypt('password'),
            'realname' => '查找用户',
            'status' => 1,
        ]);

        $result = $this->repository->findByUsername('findme');

        $this->assertInstanceOf(AdminUser::class, $result);
        $this->assertEquals('findme', $result->getUsername());
    }

    /**
     * 测试：根据用户名查找用户 - 不存在
     */
    public function test_find_by_username_returns_null_when_not_found(): void
    {
        $result = $this->repository->findByUsername('nonexistent');

        $this->assertNull($result);
    }

    /**
     * 测试：保存新用户
     */
    public function test_save_new_user(): void
    {
        $user = new AdminUser(
            'newuser',
            Password::fromPlainText('password123', $this->passwordHasher),
            '新用户',
            new Email('new@example.com'),
            new Phone('13800138000'),
            '',
            new Status(Status::ENABLED)
        );

        $result = $this->repository->save($user);

        $this->assertNotNull($result->getId());
        $this->assertDatabaseHas('admin_users', [
            'username' => 'newuser',
            'realname' => '新用户',
        ]);
    }

    /**
     * 测试：更新已有用户
     */
    public function test_save_existing_user(): void
    {
        $model = AdminUserModel::create([
            'username' => 'updateuser',
            'password' => bcrypt('password'),
            'realname' => '原名称',
            'status' => 1,
        ]);

        $user = $this->repository->findById($model->id);
        $user->setRealname('新名称');

        $this->repository->save($user);

        $this->assertDatabaseHas('admin_users', [
            'id' => $model->id,
            'realname' => '新名称',
        ]);
    }

    public function test_save_existing_user_throws_when_model_missing(): void
    {
        $user = new AdminUser(
            'missinguser',
            Password::fromPlainText('password123', $this->passwordHasher)
        );
        $user->setId(new UserId(99999));

        $this->expectException(EntityNotFoundException::class);
        $this->expectExceptionMessage('用户不存在，保存失败');

        $this->repository->save($user);
    }

    /**
     * 测试：删除用户
     */
    public function test_delete_user(): void
    {
        $model = AdminUserModel::create([
            'username' => 'deleteuser',
            'password' => bcrypt('password'),
            'realname' => '删除用户',
            'status' => 1,
        ]);

        $result = $this->repository->delete($model->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('admin_users', ['id' => $model->id]);
    }

    /**
     * 测试：删除不存在的用户
     */
    public function test_delete_non_existent_user(): void
    {
        $result = $this->repository->delete(99999);

        $this->assertFalse($result);
    }

    /**
     * 测试：分页查询
     */
    public function test_paginate(): void
    {
        AdminUserModel::create([
            'username' => 'user1',
            'password' => bcrypt('password'),
            'realname' => '用户1',
            'status' => 1,
        ]);

        AdminUserModel::create([
            'username' => 'user2',
            'password' => bcrypt('password'),
            'realname' => '用户2',
            'status' => 1,
        ]);

        $result = $this->repository->paginate([], 1, 10);

        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('total', $result);
        $this->assertCount(2, $result['data']);
        $this->assertEquals(2, $result['total']);
    }

    /**
     * 测试：分页查询 - 带筛选条件
     */
    public function test_paginate_with_filters(): void
    {
        AdminUserModel::create([
            'username' => 'admin',
            'password' => bcrypt('password'),
            'realname' => '管理员',
            'status' => 1,
        ]);

        AdminUserModel::create([
            'username' => 'user',
            'password' => bcrypt('password'),
            'realname' => '普通用户',
            'status' => 0,
        ]);

        $result = $this->repository->paginate(['status' => 1], 1, 10);

        $this->assertCount(1, $result['data']);
    }

    /**
     * 测试：检查用户名是否存在
     */
    public function test_exists_by_username(): void
    {
        AdminUserModel::create([
            'username' => 'existsuser',
            'password' => bcrypt('password'),
            'realname' => '测试',
            'status' => 1,
        ]);

        $this->assertTrue($this->repository->existsByUsername('existsuser'));
        $this->assertFalse($this->repository->existsByUsername('notexists'));
    }

    /**
     * 测试：检查用户名是否存在 - 排除指定ID
     */
    public function test_exists_by_username_with_exclude_id(): void
    {
        $model = AdminUserModel::create([
            'username' => 'testuser',
            'password' => bcrypt('password'),
            'realname' => '测试',
            'status' => 1,
        ]);

        $this->assertFalse($this->repository->existsByUsername('testuser', $model->id));
        $this->assertTrue($this->repository->existsByUsername('testuser', 99999));
    }

    /**
     * 测试：分配角色
     */
    public function test_assign_roles(): void
    {
        $user = AdminUserModel::create([
            'username' => 'roleuser',
            'password' => bcrypt('password'),
            'realname' => '角色用户',
            'status' => 1,
        ]);

        $role = RoleModel::create([
            'name' => '测试角色',
            'status' => 1,
        ]);

        $this->repository->assignRoles($user->id, [$role->id]);

        $roleIds = $this->repository->getRoleIds($user->id);
        $this->assertContains($role->id, $roleIds);
    }

    /**
     * 测试：获取用户角色ID列表 - 用户不存在
     */
    public function test_get_role_ids_returns_empty_when_user_not_found(): void
    {
        $result = $this->repository->getRoleIds(99999);

        $this->assertEmpty($result);
    }
}
