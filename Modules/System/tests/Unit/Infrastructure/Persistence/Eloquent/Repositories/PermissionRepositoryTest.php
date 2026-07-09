<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Infrastructure\Persistence\Eloquent\Repositories;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Modules\System\Domain\Entities\Permission;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\PermissionId;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\MenuModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\PermissionModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Repositories\PermissionRepository;
use Shared\Domain\Exceptions\EntityNotFoundException;
use Tests\TestCase;

class PermissionRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private PermissionRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->repository = new PermissionRepository;
    }

    /**
     * 测试：根据ID查找权限
     */
    public function test_find_by_id(): void
    {
        $model = PermissionModel::create([
            'name' => '测试权限',
            'code' => 'test:permission',
            'status' => 1,
        ]);

        $result = $this->repository->findById($model->id);

        $this->assertInstanceOf(Permission::class, $result);
        $this->assertEquals('test:permission', $result->getCode());
    }

    /**
     * 测试：根据ID查找权限 - 不存在
     */
    public function test_find_by_id_returns_null_when_not_found(): void
    {
        $result = $this->repository->findById(99999);

        $this->assertNull($result);
    }

    /**
     * 测试：根据编码查找权限
     */
    public function test_find_by_code(): void
    {
        PermissionModel::create([
            'name' => '查找权限',
            'code' => 'find:permission',
            'status' => 1,
        ]);

        $result = $this->repository->findByCode('find:permission');

        $this->assertInstanceOf(Permission::class, $result);
        $this->assertEquals('find:permission', $result->getCode());
    }

    /**
     * 测试：根据ID列表查找权限
     */
    public function test_find_by_ids(): void
    {
        $perm1 = PermissionModel::create([
            'name' => '权限1',
            'code' => 'perm:1',
            'status' => 1,
        ]);

        $perm2 = PermissionModel::create([
            'name' => '权限2',
            'code' => 'perm:2',
            'status' => 1,
        ]);

        $result = $this->repository->findByIds([$perm1->id, $perm2->id]);

        $this->assertCount(2, $result);
    }

    /**
     * 测试：根据ID列表查找权限 - 空数组
     */
    public function test_find_by_ids_with_empty_array(): void
    {
        $result = $this->repository->findByIds([]);

        $this->assertEmpty($result);
    }

    /**
     * 测试：根据菜单ID查找权限
     */
    public function test_find_by_menu_id(): void
    {
        $menu = MenuModel::create([
            'code' => 'test_menu',
            'name' => '测试菜单',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        PermissionModel::create([
            'name' => '菜单权限',
            'code' => 'menu:permission',
            'menu_id' => $menu->id,
            'status' => 1,
        ]);

        $result = $this->repository->findByMenuId($menu->id);

        $this->assertCount(1, $result);
        $this->assertEquals('menu:permission', $result[0]->getCode());
    }

    /**
     * 测试：保存新权限
     */
    public function test_save_new_permission(): void
    {
        $permission = new Permission(
            '新权限',
            'new:permission',
            new MenuId(0),
            '描述',
            Permission::TYPE_API,
            '/api/test',
            'GET',
            0,
            new Status(Status::ENABLED)
        );

        $result = $this->repository->save($permission);

        $this->assertNotNull($result->getId());
        $this->assertDatabaseHas('permissions', [
            'code' => 'new:permission',
            'name' => '新权限',
        ]);
    }

    /**
     * 测试：更新已有权限
     */
    public function test_save_existing_permission(): void
    {
        $model = PermissionModel::create([
            'name' => '原权限',
            'code' => 'old:permission',
            'status' => 1,
        ]);

        $permission = $this->repository->findById($model->id);
        $permission->setName('新权限名');

        $this->repository->save($permission);

        $this->assertDatabaseHas('permissions', [
            'id' => $model->id,
            'name' => '新权限名',
        ]);
    }

    public function test_save_existing_permission_throws_when_model_missing(): void
    {
        $permission = new Permission('已丢失权限', 'missing:permission');
        $permission->setId(new PermissionId(99999));

        $this->expectException(EntityNotFoundException::class);
        $this->expectExceptionMessage('权限不存在，保存失败');

        $this->repository->save($permission);
    }

    /**
     * 测试：删除权限
     */
    public function test_delete_permission(): void
    {
        $model = PermissionModel::create([
            'name' => '删除权限',
            'code' => 'delete:permission',
            'status' => 1,
        ]);

        $result = $this->repository->delete($model->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('permissions', ['id' => $model->id]);
    }

    /**
     * 测试：删除不存在的权限
     */
    public function test_delete_non_existent_permission(): void
    {
        $result = $this->repository->delete(99999);

        $this->assertFalse($result);
    }

    /**
     * 测试：分页查询
     */
    public function test_paginate(): void
    {
        PermissionModel::create([
            'name' => '权限1',
            'code' => 'perm:1',
            'status' => 1,
        ]);

        PermissionModel::create([
            'name' => '权限2',
            'code' => 'perm:2',
            'status' => 1,
        ]);

        $result = $this->repository->paginate([], 1, 10);

        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('total', $result);
        $this->assertCount(2, $result['data']);
    }

    /**
     * 测试：获取所有启用权限
     */
    public function test_find_all_enabled(): void
    {
        PermissionModel::create([
            'name' => '启用权限',
            'code' => 'enabled:perm',
            'status' => 1,
        ]);

        PermissionModel::create([
            'name' => '禁用权限',
            'code' => 'disabled:perm',
            'status' => 0,
        ]);

        $result = $this->repository->findAllEnabled();

        $this->assertCount(1, $result);
        $this->assertEquals('enabled:perm', $result[0]->getCode());
    }

    /**
     * 测试：检查编码是否存在
     */
    public function test_exists_by_code(): void
    {
        PermissionModel::create([
            'name' => '测试权限',
            'code' => 'exists:code',
            'status' => 1,
        ]);

        $this->assertTrue($this->repository->existsByCode('exists:code'));
        $this->assertFalse($this->repository->existsByCode('not:exists'));
    }

    /**
     * 测试：根据路径和方法查找权限
     */
    public function test_find_by_path_and_method(): void
    {
        PermissionModel::create([
            'name' => 'API权限',
            'code' => 'api:permission',
            'path' => '/api/users',
            'method' => 'GET',
            'status' => 1,
        ]);

        $result = $this->repository->findByPathAndMethod('/api/users', 'GET');

        $this->assertInstanceOf(Permission::class, $result);
        $this->assertEquals('api:permission', $result->getCode());
    }

    /**
     * 测试：根据路径和方法查找权限会使用缓存
     */
    public function test_find_by_path_and_method_uses_cache(): void
    {
        $model = PermissionModel::create([
            'name' => '缓存权限',
            'code' => 'api:cache',
            'path' => '/api/cache/{id}',
            'method' => 'GET',
            'status' => 1,
        ]);

        $first = $this->repository->findByPathAndMethod('/api/cache/1', 'GET');
        $model->update(['code' => 'api:cache:updated']);
        $second = $this->repository->findByPathAndMethod('/api/cache/1', 'GET');

        $this->assertInstanceOf(Permission::class, $first);
        $this->assertInstanceOf(Permission::class, $second);
        $this->assertSame('api:cache', $second->getCode());
    }

    /**
     * 测试：保存权限会让路径权限缓存失效
     */
    public function test_save_invalidates_path_permission_cache(): void
    {
        $model = PermissionModel::create([
            'name' => '缓存权限',
            'code' => 'api:cache',
            'path' => '/api/cache/{id}',
            'method' => 'GET',
            'status' => 1,
        ]);

        $this->repository->findByPathAndMethod('/api/cache/1', 'GET');

        $permission = $this->repository->findById($model->id);
        $permission->setCode('api:cache:updated');
        $this->repository->save($permission);

        $fresh = $this->repository->findByPathAndMethod('/api/cache/1', 'GET');

        $this->assertInstanceOf(Permission::class, $fresh);
        $this->assertSame('api:cache:updated', $fresh->getCode());
    }

    /**
     * 测试：根据动态路径和多个方法查找权限
     */
    public function test_find_by_path_and_method_supports_route_parameters_and_method_lists(): void
    {
        PermissionModel::create([
            'name' => 'API详情权限',
            'code' => 'api:show',
            'path' => '/api/users/{id}',
            'method' => 'GET|HEAD',
            'status' => 1,
        ]);

        $result = $this->repository->findByPathAndMethod('/api/users/1', 'GET');

        $this->assertInstanceOf(Permission::class, $result);
        $this->assertEquals('api:show', $result->getCode());
    }

    /**
     * 测试：HEAD 请求按 GET 权限匹配
     */
    public function test_find_by_path_and_method_maps_head_to_get(): void
    {
        PermissionModel::create([
            'name' => 'API详情权限',
            'code' => 'api:show',
            'path' => '/api/users/{id}',
            'method' => 'GET',
            'status' => 1,
        ]);

        $result = $this->repository->findByPathAndMethod('/api/users/1', 'HEAD');

        $this->assertInstanceOf(Permission::class, $result);
        $this->assertEquals('api:show', $result->getCode());
    }

    /**
     * 测试：PATCH 请求按 PUT 权限匹配
     */
    public function test_find_by_path_and_method_maps_patch_to_put(): void
    {
        PermissionModel::create([
            'name' => 'API更新权限',
            'code' => 'api:update',
            'path' => '/api/users/{id}',
            'method' => 'PUT',
            'status' => 1,
        ]);

        $result = $this->repository->findByPathAndMethod('/api/users/1', 'PATCH');

        $this->assertInstanceOf(Permission::class, $result);
        $this->assertEquals('api:update', $result->getCode());
    }

    /**
     * 测试：根据路径和方法查找权限 - 不存在
     */
    public function test_find_by_path_and_method_returns_null_when_not_found(): void
    {
        $result = $this->repository->findByPathAndMethod('/api/notexists', 'GET');

        $this->assertNull($result);
    }
}
