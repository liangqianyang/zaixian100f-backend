<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\MenuModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\PermissionModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\RoleModel;
use Tests\TestCase;

class PermissionModelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 测试：创建权限
     */
    public function test_can_create_permission(): void
    {
        $permission = PermissionModel::create([
            'name' => '测试权限',
            'code' => 'test:permission',
            'description' => '测试描述',
            'type' => 1,
            'path' => '/api/test',
            'method' => 'GET',
            'sort' => 1,
            'status' => 1,
        ]);

        $this->assertDatabaseHas('permissions', [
            'id' => $permission->id,
            'name' => '测试权限',
            'code' => 'test:permission',
        ]);
    }

    /**
     * 测试：权限关联菜单
     */
    public function test_permission_belongs_to_menu(): void
    {
        $menu = MenuModel::create([
            'name' => '测试菜单',
            'code' => 'test_menu',
            'type' => 1,
            'sort' => 1,
            'status' => 1,
        ]);

        $permission = PermissionModel::create([
            'name' => '测试权限',
            'code' => 'test:permission',
            'menu_id' => $menu->id,
            'status' => 1,
        ]);

        $this->assertNotNull($permission->menu);
        $this->assertEquals($menu->id, $permission->menu->id);
        $this->assertEquals('测试菜单', $permission->menu->name);
    }

    /**
     * 测试：权限关联角色
     */
    public function test_permission_belongs_to_many_roles(): void
    {
        $permission = PermissionModel::create([
            'name' => '测试权限',
            'code' => 'test:permission',
            'status' => 1,
        ]);

        $role1 = RoleModel::create([
            'name' => '角色1',
            'code' => 'role1',
            'status' => 1,
        ]);

        $role2 = RoleModel::create([
            'name' => '角色2',
            'code' => 'role2',
            'status' => 1,
        ]);

        $permission->roles()->attach([$role1->id, $role2->id]);

        $this->assertCount(2, $permission->roles);
        $this->assertTrue($permission->roles->contains($role1));
        $this->assertTrue($permission->roles->contains($role2));
    }

    /**
     * 测试：权限属性类型转换
     */
    public function test_permission_casts_attributes(): void
    {
        $permission = PermissionModel::create([
            'name' => '测试权限',
            'code' => 'test:permission',
            'menu_id' => 1,
            'type' => 2,
            'sort' => 10,
            'status' => 1,
        ]);

        $this->assertIsInt($permission->menu_id);
        $this->assertIsInt($permission->type);
        $this->assertIsInt($permission->sort);
        $this->assertIsInt($permission->status);
    }

    /**
     * 测试：权限没有菜单时返回 null
     */
    public function test_permission_menu_returns_null_when_not_exists(): void
    {
        $permission = PermissionModel::create([
            'name' => '测试权限',
            'code' => 'test:permission',
            'menu_id' => 0,
            'status' => 1,
        ]);

        $this->assertNull($permission->menu);
    }

    /**
     * 测试：权限与角色的多对多关联操作
     */
    public function test_permission_roles_sync(): void
    {
        $permission = PermissionModel::create([
            'name' => '测试权限',
            'code' => 'test:permission',
            'status' => 1,
        ]);

        $role1 = RoleModel::create(['name' => '角色A', 'code' => 'roleA', 'status' => 1]);
        $role2 = RoleModel::create(['name' => '角色B', 'code' => 'roleB', 'status' => 1]);
        $role3 = RoleModel::create(['name' => '角色C', 'code' => 'roleC', 'status' => 1]);

        // 初始绑定
        $permission->roles()->attach([$role1->id, $role2->id]);
        $this->assertCount(2, $permission->fresh()->roles);

        // 同步操作
        $permission->roles()->sync([$role2->id, $role3->id]);
        $permission->refresh();

        $this->assertCount(2, $permission->roles);
        $this->assertFalse($permission->roles->contains($role1));
        $this->assertTrue($permission->roles->contains($role2));
        $this->assertTrue($permission->roles->contains($role3));
    }
}
