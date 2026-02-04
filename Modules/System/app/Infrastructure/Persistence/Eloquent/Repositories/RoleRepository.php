<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Persistence\Eloquent\Repositories;

use Modules\System\Domain\Entities\Role;
use Modules\System\Domain\Repositories\RoleRepositoryInterface;
use Modules\System\Domain\ValueObjects\RoleId;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\RoleModel;
use DateTimeImmutable;

/**
 * 角色仓储实现
 */
class RoleRepository implements RoleRepositoryInterface
{
    public function findById(int $id): ?Role
    {
        $model = RoleModel::find($id);
        return $model ? $this->toEntity($model) : null;
    }

    public function findByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $models = RoleModel::whereIn('id', $ids)->get();
        return $models->map(fn($model) => $this->toEntity($model))->toArray();
    }

    public function save(Role $role): Role
    {
        $data = [
            'name' => $role->getName(),
            'description' => $role->getDescription(),
            'sort' => $role->getSort(),
            'status' => $role->getStatus()->getValue(),
        ];

        if ($role->getId() !== null) {
            $model = RoleModel::find($role->getId()->getValue());
            if ($model) {
                $model->update($data);
            }
        } else {
            $model = RoleModel::create($data);
            $role->setId(new RoleId($model->id));
        }

        return $role;
    }

    public function delete(int $id): bool
    {
        $model = RoleModel::find($id);
        if ($model) {
            $model->permissions()->detach();
            $model->adminUsers()->detach();
            return $model->delete();
        }
        return false;
    }

    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $query = RoleModel::query();

        if (isset($filters['name'])) {
            $query->where('name', 'like', '%' . $filters['name'] . '%');
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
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
        $models = RoleModel::where('status', Status::ENABLED)
            ->orderBy('sort')
            ->get();

        return $models->map(fn($model) => $this->toEntity($model))->toArray();
    }

    public function assignPermissions(int $roleId, array $permissionIds): void
    {
        $model = RoleModel::find($roleId);
        if ($model) {
            $model->permissions()->sync($permissionIds);
        }
    }

    public function getPermissionIds(int $roleId): array
    {
        $model = RoleModel::find($roleId);
        if (!$model) {
            return [];
        }
        return $model->permissions()->pluck('permissions.id')->toArray();
    }

    private function toEntity(RoleModel $model): Role
    {
        $role = new Role(
            $model->name,
            $model->description,
            $model->sort,
            new Status($model->status)
        );

        $role->setId(new RoleId($model->id));
        $role->setCreatedAt(new DateTimeImmutable($model->created_at->toDateTimeString()));
        $role->setUpdatedAt(new DateTimeImmutable($model->updated_at->toDateTimeString()));
        $role->setPermissionIds($this->getPermissionIds($model->id));

        return $role;
    }
}
