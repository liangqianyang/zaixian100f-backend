<?php

namespace Modules\System\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SystemDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // 1. 创建或更新超级管理员角色
        DB::table('roles')->updateOrInsert(
            ['name' => '超级管理员'],
            [
                'description' => '拥有系统所有权限',
                'sort' => 0,
                'status' => 1,
                'updated_at' => $now,
            ]
        );
        $roleId = (int) DB::table('roles')->where('name', '超级管理员')->value('id');

        // 2. 创建或更新超级管理员账号 (admin / admin123)
        DB::table('admin_users')->updateOrInsert(
            ['username' => 'admin'],
            [
                'password' => Hash::make('admin123'),
                'realname' => '超级管理员',
                'email' => 'admin@zaixian100f.com',
                'phone' => '',
                'avatar' => '',
                'status' => 1,
                'updated_at' => $now,
            ]
        );
        $adminId = (int) DB::table('admin_users')->where('username', 'admin')->value('id');

        // 3. 关联管理员与角色
        DB::table('admin_user_roles')->updateOrInsert(
            ['admin_user_id' => $adminId, 'role_id' => $roleId],
            ['updated_at' => $now]
        );

        // 4. 创建或更新菜单
        $this->createMenus();

        // 5. 扫描控制器权限注解并关联菜单
        Artisan::call('permission:scan');
        $permissions = DB::table('permissions')->pluck('id')->all();

        // 6. 关联角色与权限（超级管理员拥有所有权限）
        foreach ($permissions as $permissionId) {
            DB::table('role_permissions')->updateOrInsert(
                ['role_id' => $roleId, 'permission_id' => $permissionId],
                ['updated_at' => $now]
            );
        }

        // 7. Casbin 规则 - 超级管理员拥有所有权限
        DB::table('casbin_rules')->updateOrInsert(
            ['ptype' => 'p', 'v0' => 'role_'.$roleId, 'v1' => '*', 'v2' => '*'],
            ['v3' => '', 'v4' => '', 'v5' => '', 'updated_at' => $now]
        );

        DB::table('casbin_rules')->updateOrInsert(
            ['ptype' => 'g', 'v0' => 'user_'.$adminId, 'v1' => 'role_'.$roleId],
            ['v2' => '', 'v3' => '', 'v4' => '', 'v5' => '', 'updated_at' => $now]
        );
    }

    private function createMenus(): array
    {
        $menus = [];

        // --- 一级菜单: 系统管理 ---
        $menus['system'] = $this->upsertMenu([
            'parent_id' => 0,
            'code' => 'system',
            'name' => '系统管理',
            'type' => 1,
            'route_name' => 'SystemParent',
            'path' => '/system',
            'component' => '',
            'redirect' => '/system/user',
            'icon' => 'ep:setting',
            'sort' => 99,
            'status' => 1,
        ]);

        // --- 二级菜单: 用户管理 ---
        $menus['system:user'] = $this->upsertMenu([
            'parent_id' => $menus['system'],
            'code' => 'system:user',
            'name' => '用户管理',
            'type' => 1,
            'route_name' => 'SystemUser',
            'path' => '/system/user',
            'component' => '/system/user/index',
            'icon' => 'ep:user',
            'sort' => 1,
            'status' => 1,
        ]);

        // --- 二级菜单: 菜单管理 ---
        $menus['system:menu'] = $this->upsertMenu([
            'parent_id' => $menus['system'],
            'code' => 'system:menu',
            'name' => '菜单管理',
            'type' => 1,
            'route_name' => 'SystemMenu',
            'path' => '/system/menu',
            'component' => '/system/menu/index',
            'icon' => 'ep:menu',
            'sort' => 2,
            'status' => 1,
        ]);

        // --- 二级菜单: 角色管理 ---
        $menus['system:role'] = $this->upsertMenu([
            'parent_id' => $menus['system'],
            'code' => 'system:role',
            'name' => '角色管理',
            'type' => 1,
            'route_name' => 'SystemRole',
            'path' => '/system/role',
            'component' => '/system/role/index',
            'icon' => 'ep:key',
            'sort' => 3,
            'status' => 1,
        ]);

        // --- 二级菜单: 权限管理 ---
        $menus['system:permission'] = $this->upsertMenu([
            'parent_id' => $menus['system'],
            'code' => 'system:permission',
            'name' => '权限管理',
            'type' => 1,
            'route_name' => 'SystemPermission',
            'path' => '/system/permission',
            'component' => '/system/permission/index',
            'icon' => 'ep:lock',
            'sort' => 4,
            'status' => 1,
        ]);

        // --- 二级菜单: 操作日志 ---
        $menus['system:operation_log'] = $this->upsertMenu([
            'parent_id' => $menus['system'],
            'code' => 'system:operation_log',
            'name' => '操作日志',
            'type' => 1,
            'route_name' => 'SystemOperationLog',
            'path' => '/system/operation-log',
            'component' => '/system/operation-log/index',
            'icon' => 'ep:document',
            'sort' => 5,
            'status' => 1,
        ]);

        return $menus;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function upsertMenu(array $data): int
    {
        $now = now();
        $code = $data['code'];

        DB::table('menus')->updateOrInsert(
            ['code' => $code],
            array_merge([
                'parent_id' => 0,
                'name' => '',
                'type' => 1,
                'route_name' => '',
                'path' => '',
                'component' => '',
                'redirect' => '',
                'icon' => '',
                'right_icon' => '',
                'enter_transition' => '',
                'leave_transition' => '',
                'active_menu' => '',
                'is_show' => true,
                'show_parent' => true,
                'is_cache' => false,
                'is_tab' => true,
                'is_affix' => false,
                'iframe_url' => '',
                'iframe_loading' => true,
                'sort' => 99,
                'status' => 1,
            ], $data, ['updated_at' => $now])
        );

        return (int) DB::table('menus')->where('code', $code)->value('id');
    }
}
