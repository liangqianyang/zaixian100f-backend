<?php

declare(strict_types=1);

namespace Modules\System\Tests\Feature\Concerns;

use Modules\System\Infrastructure\Persistence\Eloquent\Models\AdminUserModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\CasbinRuleModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\PermissionModel;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\RoleModel;
use Modules\System\Interfaces\Scanners\ControllerPermissionScanner;

trait AuthenticatesAdminUser
{
    private string $token;

    private AdminUserModel $adminUser;

    /**
     * 设置已认证用户
     *
     * @param  array<int, array<string, mixed>>  $permissions
     */
    private function setupAuthenticatedUser(array $permissions): void
    {
        $this->adminUser = AdminUserModel::create([
            'username' => 'admin',
            'password' => bcrypt('password123'),
            'realname' => '管理员',
            'status' => 1,
        ]);

        $role = RoleModel::create([
            'name' => '超级管理员',
            'description' => '拥有所有权限',
            'status' => 1,
        ]);

        $permissionDefaults = $this->scannedPermissionDefaults();

        foreach ($permissions as $permissionData) {
            $permissionData = array_merge(
                $permissionDefaults[$permissionData['code']] ?? [],
                $permissionData
            );

            $permission = PermissionModel::create($permissionData);
            $role->permissions()->attach($permission->id);

            CasbinRuleModel::create([
                'ptype' => 'p',
                'v0' => 'role_'.$role->id,
                'v1' => 'permission_'.$permission->id,
                'v2' => '*',
            ]);
        }

        $this->adminUser->roles()->attach($role->id);

        CasbinRuleModel::create([
            'ptype' => 'g',
            'v0' => 'user_'.$this->adminUser->id,
            'v1' => 'role_'.$role->id,
        ]);

        $response = $this->postJson('/api/admin/login', [
            'username' => 'admin',
            'password' => 'password123',
        ]);

        $this->token = $response->json('data.token');
    }

    /**
     * @return array<string, array{type: int, path: string, method: string}>
     */
    private function scannedPermissionDefaults(): array
    {
        $scanner = new ControllerPermissionScanner;
        $defaults = [];

        foreach ($scanner->scan(base_path('Modules/System/app/Interfaces/Controllers')) as $permission) {
            $defaults[$permission['code']] = [
                'type' => $permission['type'],
                'path' => $permission['path'],
                'method' => $permission['method'],
            ];
        }

        return $defaults;
    }
}
