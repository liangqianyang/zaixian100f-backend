<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Infrastructure\Persistence\Eloquent\Repositories;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\System\Domain\Entities\Role;
use Modules\System\Domain\ValueObjects\RoleId;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\PermissionModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\RoleModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Repositories\RoleRepository;
use Shared\Domain\Exceptions\EntityNotFoundException;
use Tests\TestCase;

class RoleRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private RoleRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new RoleRepository;
    }

    /**
     * 测试：根据ID查找角色
     */
    public function test_find_by_id(): void
    {
        $model = RoleModel::create([
            'name' => '测试角色',
            'status' => 1,
        ]);

        $result = $this->repository->findById($model->id);

        $this->assertInstanceOf(Role::class, $result);
        $this->assertEquals('测试角色', $result->getName());
    }

    /**
     * 测试：根据ID查找角色 - 不存在
     */
    public function test_find_by_id_returns_null_when_not_found(): void
    {
        $result = $this->repository->findById(99999);

        $this->assertNull($result);
    }

    /**
     * 测试：根据ID列表查找角色
     */
    public function test_find_by_ids(): void
    {
        $role1 = RoleModel::create([
            'name' => '角色1',
            'status' => 1,
        ]);

        $role2 = RoleModel::create([
            'name' => '角色2',
            'status' => 1,
        ]);

        $result = $this->repository->findByIds([$role1->id, $role2->id]);

        $this->assertCount(2, $result);
    }

    /**
     * 测试：根据ID列表查找角色 - 空数组
     */
    public function test_find_by_ids_with_empty_array(): void
    {
        $result = $this->repository->findByIds([]);

        $this->assertEmpty($result);
    }

    /**
     * 测试：保存新角色
     */
    public function test_save_new_role(): void
    {
        $role = new Role(
            '新角色',
            '描述',
            0,
            new Status(Status::ENABLED)
        );

        $result = $this->repository->save($role);

        $this->assertNotNull($result->getId());
        $this->assertDatabaseHas('roles', [
            'name' => '新角色',
        ]);
    }

    /**
     * 测试：更新已有角色
     */
    public function test_save_existing_role(): void
    {
        $model = RoleModel::create([
            'name' => '原角色',
            'status' => 1,
        ]);

        $role = $this->repository->findById($model->id);
        $role->setName('新角色名');

        $this->repository->save($role);

        $this->assertDatabaseHas('roles', [
            'id' => $model->id,
            'name' => '新角色名',
        ]);
    }

    public function test_save_existing_role_throws_when_model_missing(): void
    {
        $role = new Role('已丢失角色');
        $role->setId(new RoleId(99999));

        $this->expectException(EntityNotFoundException::class);
        $this->expectExceptionMessage('角色不存在，保存失败');

        $this->repository->save($role);
    }

    /**
     * 测试：删除角色
     */
    public function test_delete_role(): void
    {
        $model = RoleModel::create([
            'name' => '删除角色',
            'status' => 1,
        ]);

        $result = $this->repository->delete($model->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('roles', ['id' => $model->id]);
    }

    /**
     * 测试：删除不存在的角色
     */
    public function test_delete_non_existent_role(): void
    {
        $result = $this->repository->delete(99999);

        $this->assertFalse($result);
    }

    /**
     * 测试：分页查询
     */
    public function test_paginate(): void
    {
        RoleModel::create([
            'name' => '角色1',
            'status' => 1,
        ]);

        RoleModel::create([
            'name' => '角色2',
            'status' => 1,
        ]);

        $result = $this->repository->paginate([], 1, 10);

        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('total', $result);
        $this->assertCount(2, $result['data']);
    }

    /**
     * 测试：分页查询 - 带筛选条件
     */
    public function test_paginate_with_filters(): void
    {
        RoleModel::create([
            'name' => '管理员',
            'status' => 1,
        ]);

        RoleModel::create([
            'name' => '普通用户',
            'status' => 0,
        ]);

        $result = $this->repository->paginate(['status' => 1], 1, 10);

        $this->assertCount(1, $result['data']);
    }

    /**
     * 测试：获取所有启用角色
     */
    public function test_find_all_enabled(): void
    {
        RoleModel::create([
            'name' => '启用角色',
            'status' => 1,
        ]);

        RoleModel::create([
            'name' => '禁用角色',
            'status' => 0,
        ]);

        $result = $this->repository->findAllEnabled();

        $this->assertCount(1, $result);
        $this->assertEquals('启用角色', $result[0]->getName());
    }

    /**
     * 测试：分配权限
     */
    public function test_assign_permissions(): void
    {
        $role = RoleModel::create([
            'name' => '测试角色',
            'status' => 1,
        ]);

        $perm = PermissionModel::create([
            'name' => '测试权限',
            'code' => 'test:permission',
            'status' => 1,
        ]);

        $this->repository->assignPermissions($role->id, [$perm->id]);

        $permIds = $this->repository->getPermissionIds($role->id);
        $this->assertContains($perm->id, $permIds);
    }

    /**
     * 测试：获取权限ID列表 - 角色不存在
     */
    public function test_get_permission_ids_returns_empty_when_role_not_found(): void
    {
        $result = $this->repository->getPermissionIds(99999);

        $this->assertEmpty($result);
    }

    /**
     * 测试：删除角色时清除关联
     */
    public function test_delete_clears_associations(): void
    {
        $role = RoleModel::create([
            'name' => '关联角色',
            'status' => 1,
        ]);

        $perm = PermissionModel::create([
            'name' => '关联权限',
            'code' => 'assoc:permission',
            'status' => 1,
        ]);

        $role->permissions()->attach($perm->id);

        $this->repository->delete($role->id);

        $this->assertDatabaseMissing('role_permissions', [
            'role_id' => $role->id,
        ]);
    }
}
