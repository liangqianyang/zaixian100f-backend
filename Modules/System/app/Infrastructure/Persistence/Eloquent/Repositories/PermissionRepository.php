<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Persistence\Eloquent\Repositories;

use DateMalformedStringException;
use Modules\System\Domain\Entities\Permission;
use Modules\System\Domain\Repositories\PermissionRepositoryInterface;
use Modules\System\Domain\ValueObjects\PermissionId;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\PermissionModel;
use DateTimeImmutable;

/**
 * 权限仓储实现
 */
class PermissionRepository implements PermissionRepositoryInterface
{
    /**
     * 根据 ID 查找权限
     *
     * @param int $id 权限 ID
     * @return Permission|null
     * @throws DateMalformedStringException
     */
    public function findById(int $id): ?Permission
    {
        $model = PermissionModel::find($id);
        return $model ? $this->toEntity($model) : null;
    }

    /**
     * 根据编码查找权限
     *
     * @param string $code 权限编码
     * @return Permission|null
     * @throws DateMalformedStringException
     */
    public function findByCode(string $code): ?Permission
    {
        $model = PermissionModel::where('code', $code)->first();
        return $model ? $this->toEntity($model) : null;
    }

    /**
     * 根据 ID 数组批量查找权限
     *
     * @param array<int> $ids 权限 ID 数组
     * @return array<Permission>
     * @throws DateMalformedStringException
     */
    public function findByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $models = PermissionModel::whereIn('id', $ids)->orderBy('sort')->get();
        return $models->map(fn($model) => $this->toEntity($model))->toArray();
    }

    /**
     * 根据菜单 ID 查找权限列表
     *
     * @param int $menuId 菜单 ID
     * @return array<Permission>
     * @throws DateMalformedStringException
     */
    public function findByMenuId(int $menuId): array
    {
        $models = PermissionModel::where('menu_id', $menuId)->orderBy('sort')->get();
        return $models->map(fn($model) => $this->toEntity($model))->toArray();
    }

    /**
     * 保存权限（新增或更新）
     *
     * @param Permission $permission 权限实体
     * @return Permission
     */
    public function save(Permission $permission): Permission
    {
        $data = [
            'menu_id' => $permission->getMenuId()->getValue(),
            'name' => $permission->getName(),
            'code' => $permission->getCode(),
            'description' => $permission->getDescription(),
            'type' => $permission->getType(),
            'path' => $permission->getPath(),
            'method' => $permission->getMethod(),
            'sort' => $permission->getSort(),
            'status' => $permission->getStatus()->getValue(),
        ];

        if ($permission->getId() !== null) {
            $model = PermissionModel::find($permission->getId()->getValue());
            if ($model) {
                $model->update($data);
            }
        } else {
            $model = PermissionModel::create($data);
            $permission->setId(new PermissionId($model->id));
        }

        return $permission;
    }

    /**
     * 批量保存权限
     *
     * @param array<Permission> $permissions 权限实体数组
     * @return void
     */
    public function saveMany(array $permissions): void
    {
        foreach ($permissions as $permission) {
            $this->save($permission);
        }
    }

    /**
     * 删除权限
     *
     * @param int $id 权限 ID
     * @return bool
     */
    public function delete(int $id): bool
    {
        $model = PermissionModel::find($id);
        if ($model) {
            $model->roles()->detach();
            return $model->delete();
        }
        return false;
    }

    /**
     * 分页查询权限列表
     *
     * @param array<string, mixed> $filters 过滤条件
     * @param int $page 页码
     * @param int $perPage 每页数量
     * @return array{data: array<Permission>, total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $query = PermissionModel::query();

        if (isset($filters['name'])) {
            $query->where('name', 'like', '%' . $filters['name'] . '%');
        }

        if (isset($filters['code'])) {
            $query->where('code', 'like', '%' . $filters['code'] . '%');
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['menu_id'])) {
            $query->where('menu_id', $filters['menu_id']);
        }

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        $total = $query->count();
        $models = $query->orderBy('sort')
            ->orderBy('id', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $data = $models->map(fn($model) => $this->toEntity($model))->toArray();

        return ['data' => $data, 'total' => $total];
    }

    /**
     * 获取所有启用的权限
     *
     * @return array<Permission>
     * @throws DateMalformedStringException
     */
    public function findAllEnabled(): array
    {
        $models = PermissionModel::where('status', Status::ENABLED)
            ->orderBy('sort')
            ->get();

        return $models->map(fn($model) => $this->toEntity($model))->toArray();
    }

    /**
     * 检查权限编码是否存在
     *
     * @param string $code 权限编码
     * @param int|null $excludeId 排除的权限 ID（用于更新时检查）
     * @return bool
     */
    public function existsByCode(string $code, ?int $excludeId = null): bool
    {
        $query = PermissionModel::where('code', $code);
        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }
        return $query->exists();
    }

    /**
     * 根据路径和请求方法查找权限
     *
     * @param string $path 路由路径
     * @param string $method 请求方法（GET、POST 等）
     * @return Permission|null
     * @throws DateMalformedStringException
     */
    public function findByPathAndMethod(string $path, string $method): ?Permission
    {
        $model = PermissionModel::where('path', $path)
            ->where('method', strtoupper($method))
            ->where('status', Status::ENABLED)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * 将 Model 转换为 Entity
     *
     * @param PermissionModel $model
     * @return Permission
     * @throws DateMalformedStringException
     */
    private function toEntity(PermissionModel $model): Permission
    {
        $permission = new Permission(
            $model->name,
            $model->code,
            new MenuId($model->menu_id),
            $model->description,
            $model->type,
            $model->path,
            $model->method,
            $model->sort,
            new Status($model->status)
        );

        $permission->setId(new PermissionId($model->id));
        $permission->setCreatedAt(new DateTimeImmutable($model->created_at->toDateTimeString()));
        $permission->setUpdatedAt(new DateTimeImmutable($model->updated_at->toDateTimeString()));

        return $permission;
    }
}
