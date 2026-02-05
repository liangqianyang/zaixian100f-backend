<?php

declare(strict_types=1);

namespace Modules\System\Application\Services;

use Modules\System\Domain\Entities\Role;
use Modules\System\Domain\Repositories\RoleRepositoryInterface;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Infrastructure\Authorization\CasbinManager;

/**
 * 角色应用服务
 */
class RoleService
{
    public function __construct(
        private readonly RoleRepositoryInterface $roleRepository,
        private readonly CasbinManager $casbinManager
    ) {
    }

    /**
     * 创建角色
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): Role
    {
        $role = new Role(
            $data['name'],
            $data['description'] ?? '',
            $data['sort'] ?? 0,
            new Status($data['status'] ?? Status::ENABLED)
        );

        $role = $this->roleRepository->save($role);

        // 分配权限
        if (!empty($data['permission_ids']) && $role->getId() !== null) {
            $this->roleRepository->assignPermissions($role->getId()->getValue(), $data['permission_ids']);
            $this->syncCasbinPolicies($role->getId()->getValue(), $data['permission_ids']);
        }

        return $role;
    }

    /**
     * 更新角色
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): Role
    {
        $role = $this->roleRepository->findById($id);
        if ($role === null) {
            throw new \InvalidArgumentException('角色不存在');
        }

        if (isset($data['name'])) {
            $role->setName($data['name']);
        }

        if (isset($data['description'])) {
            $role->setDescription($data['description']);
        }

        if (isset($data['sort'])) {
            $role->setSort($data['sort']);
        }

        if (isset($data['status'])) {
            if ($data['status'] === Status::ENABLED) {
                $role->enable();
            } else {
                $role->disable();
            }
        }

        $role = $this->roleRepository->save($role);

        // 更新权限
        if (isset($data['permission_ids']) && $role->getId() !== null) {
            $this->roleRepository->assignPermissions($role->getId()->getValue(), $data['permission_ids']);
            $this->syncCasbinPolicies($role->getId()->getValue(), $data['permission_ids']);
        }

        return $role;
    }

    /**
     * 删除角色
     */
    public function delete(int $id): bool
    {
        // 清除 Casbin 策略
        $this->clearCasbinPolicies($id);

        return $this->roleRepository->delete($id);
    }

    /**
     * 获取角色详情
     */
    public function findById(int $id): ?Role
    {
        return $this->roleRepository->findById($id);
    }

    /**
     * 分页查询角色
     *
     * @param array<string, mixed> $filters
     * @return array{data: Role[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        return $this->roleRepository->paginate($filters, $page, $perPage);
    }

    /**
     * 获取所有启用的角色
     *
     * @return Role[]
     */
    public function findAllEnabled(): array
    {
        return $this->roleRepository->findAllEnabled();
    }

    /**
     * 同步 Casbin 策略
     *
     * @param array<int> $permissionIds
     */
    private function syncCasbinPolicies(int $roleId, array $permissionIds): void
    {
        // 清除旧策略
        $this->clearCasbinPolicies($roleId);

        // 添加新策略
        $roleName = 'role_' . $roleId;
        foreach ($permissionIds as $permissionId) {
            $this->casbinManager->addPermissionForRole($roleName, 'permission_' . $permissionId);
        }
    }

    /**
     * 清除角色的 Casbin 策略
     */
    private function clearCasbinPolicies(int $roleId): void
    {
        $roleName = 'role_' . $roleId;
        $permissions = $this->casbinManager->getPermissionsForRole($roleName);
        foreach ($permissions as $permission) {
            if (isset($permission[1])) {
                $this->casbinManager->removePermissionForRole($roleName, $permission[1]);
            }
        }
    }
}
