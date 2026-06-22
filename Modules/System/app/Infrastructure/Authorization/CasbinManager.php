<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Authorization;

use Casbin\Enforcer;
use Casbin\Model\Model;

/**
 * Casbin 管理器
 */
class CasbinManager
{
    private ?Enforcer $enforcer = null;

    /** 懒加载 Casbin Enforcer：首次访问时按配置加载模型与适配器并缓存。 */
    public function getEnforcer(): Enforcer
    {
        if ($this->enforcer === null) {
            $config = config('casbin');
            $model = new Model;
            $model->loadModel($config['model']);

            $adapterClass = $config['adapter']['class'];
            $adapter = new $adapterClass;

            $this->enforcer = new Enforcer($model, $adapter);
        }

        return $this->enforcer;
    }

    /**
     * 检查权限
     */
    public function enforce(string $sub, string $obj, string $act): bool
    {
        return $this->getEnforcer()->enforce($sub, $obj, $act);
    }

    /**
     * 添加策略
     */
    public function addPolicy(string $sub, string $obj, string $act): bool
    {
        return $this->getEnforcer()->addPolicy($sub, $obj, $act);
    }

    /**
     * 移除策略
     */
    public function removePolicy(string $sub, string $obj, string $act): bool
    {
        return $this->getEnforcer()->removePolicy($sub, $obj, $act);
    }

    /**
     * 为角色添加权限
     */
    public function addPermissionForRole(string $role, string $permission, string $action = '*'): bool
    {
        return $this->addPolicy($role, $permission, $action);
    }

    /**
     * 移除角色的权限
     */
    public function removePermissionForRole(string $role, string $permission, string $action = '*'): bool
    {
        return $this->removePolicy($role, $permission, $action);
    }

    /**
     * 获取角色的所有权限
     *
     * @return array<array<string>>
     */
    public function getPermissionsForRole(string $role): array
    {
        return $this->getEnforcer()->getPermissionsForUser($role);
    }

    /**
     * 为用户分配角色
     */
    public function addRoleForUser(string $user, string $role): bool
    {
        return $this->getEnforcer()->addRoleForUser($user, $role);
    }

    /**
     * 移除用户的角色
     */
    public function removeRoleForUser(string $user, string $role): bool
    {
        return $this->getEnforcer()->deleteRoleForUser($user, $role);
    }

    /**
     * 获取用户的所有角色
     *
     * @return array<string>
     */
    public function getRolesForUser(string $user): array
    {
        return $this->getEnforcer()->getRolesForUser($user);
    }

    /**
     * 清除所有策略并重新加载
     */
    public function reloadPolicy(): void
    {
        $this->getEnforcer()->loadPolicy();
    }
}
