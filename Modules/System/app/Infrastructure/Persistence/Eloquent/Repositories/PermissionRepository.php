<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Persistence\Eloquent\Repositories;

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
    public function findById(int $id): ?Permission
    {
        $model = PermissionModel::find($id);
        return $model ? $this->toEntity($model) : null;
    }

    public function findByCode(string $code): ?Permission
    {
        $model = PermissionModel::where('code', $code)->first();
        return $model ? $this->toEntity($model) : null;
    }

    public function findByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $models = PermissionModel::whereIn('id', $ids)->orderBy('sort')->get();
        return $models->map(fn($model) => $this->toEntity($model))->toArray();
    }

    public function findByMenuId(int $menuId): array
    {
        $models = PermissionModel::where('menu_id', $menuId)->orderBy('sort')->get();
        return $models->map(fn($model) => $this->toEntity($model))->toArray();
    }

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

    public function saveMany(array $permissions): void
    {
        foreach ($permissions as $permission) {
            $this->save($permission);
        }
    }

    public function delete(int $id): bool
    {
        $model = PermissionModel::find($id);
        if ($model) {
            $model->roles()->detach();
            return $model->delete();
        }
        return false;
    }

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

    public function findAllEnabled(): array
    {
        $models = PermissionModel::where('status', Status::ENABLED)
            ->orderBy('sort')
            ->get();

        return $models->map(fn($model) => $this->toEntity($model))->toArray();
    }

    public function existsByCode(string $code, ?int $excludeId = null): bool
    {
        $query = PermissionModel::where('code', $code);
        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }
        return $query->exists();
    }

    public function findByPathAndMethod(string $path, string $method): ?Permission
    {
        $model = PermissionModel::where('path', $path)
            ->where('method', strtoupper($method))
            ->where('status', Status::ENABLED)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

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
