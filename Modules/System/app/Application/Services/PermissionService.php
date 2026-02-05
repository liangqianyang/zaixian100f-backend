<?php

declare(strict_types=1);

namespace Modules\System\Application\Services;

use Modules\System\Domain\Entities\Permission;
use Modules\System\Domain\Repositories\PermissionRepositoryInterface;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\Status;

/**
 * 权限应用服务
 */
readonly class PermissionService
{
    public function __construct(
        private PermissionRepositoryInterface $permissionRepository
    ) {
    }

    /**
     * 创建权限
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): Permission
    {
        if ($this->permissionRepository->existsByCode($data['code'])) {
            throw new \InvalidArgumentException('权限编码已存在');
        }

        $permission = new Permission(
            $data['name'],
            $data['code'],
            new MenuId($data['menu_id'] ?? 0),
            $data['description'] ?? '',
            $data['type'] ?? Permission::TYPE_API,
            $data['path'] ?? '',
            strtoupper($data['method'] ?? ''),
            $data['sort'] ?? 0,
            new Status($data['status'] ?? Status::ENABLED)
        );

        return $this->permissionRepository->save($permission);
    }

    /**
     * 更新权限
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): Permission
    {
        $permission = $this->permissionRepository->findById($id);
        if ($permission === null) {
            throw new \InvalidArgumentException('权限不存在');
        }

        if (isset($data['code']) && $this->permissionRepository->existsByCode($data['code'], $id)) {
            throw new \InvalidArgumentException('权限编码已存在');
        }

        if (isset($data['name'])) {
            $permission->setName($data['name']);
        }

        if (isset($data['code'])) {
            $permission->setCode($data['code']);
        }

        if (isset($data['menu_id'])) {
            $permission->setMenuId(new MenuId($data['menu_id']));
        }

        if (isset($data['description'])) {
            $permission->setDescription($data['description']);
        }

        if (isset($data['type'])) {
            $permission->setType($data['type']);
        }

        if (isset($data['path'])) {
            $permission->setPath($data['path']);
        }

        if (isset($data['method'])) {
            $permission->setMethod(strtoupper($data['method']));
        }

        if (isset($data['sort'])) {
            $permission->setSort($data['sort']);
        }

        if (isset($data['status'])) {
            if ($data['status'] === Status::ENABLED) {
                $permission->enable();
            } else {
                $permission->disable();
            }
        }

        return $this->permissionRepository->save($permission);
    }

    /**
     * 删除权限
     */
    public function delete(int $id): bool
    {
        return $this->permissionRepository->delete($id);
    }

    /**
     * 获取权限详情
     */
    public function findById(int $id): ?Permission
    {
        return $this->permissionRepository->findById($id);
    }

    /**
     * 分页查询权限
     *
     * @param array<string, mixed> $filters
     * @return array{data: Permission[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        return $this->permissionRepository->paginate($filters, $page, $perPage);
    }

    /**
     * 获取所有启用的权限
     *
     * @return Permission[]
     */
    public function findAllEnabled(): array
    {
        return $this->permissionRepository->findAllEnabled();
    }
}
