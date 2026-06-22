<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Persistence\Eloquent\Repositories;

use DateMalformedStringException;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Modules\System\Domain\Entities\Role;
use Modules\System\Domain\Repositories\RoleRepositoryInterface;
use Modules\System\Domain\ValueObjects\RoleId;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\RoleModel;
use Shared\Domain\Exceptions\BusinessException;
use Shared\Domain\Exceptions\EntityNotFoundException;

/**
 * 角色仓储实现
 */
class RoleRepository implements RoleRepositoryInterface
{
    /**
     * 根据 ID 查找角色
     *
     * @param  int  $id  角色 ID
     *
     * @throws DateMalformedStringException
     */
    public function findById(int $id): ?Role
    {
        $model = RoleModel::with('permissions:id')->find($id);

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * 根据 ID 数组批量查找角色
     *
     * @param  array<int>  $ids  角色 ID 数组
     * @return array<Role>
     *
     * @throws DateMalformedStringException
     */
    public function findByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $models = RoleModel::with('permissions:id')->whereIn('id', $ids)->get();

        return $models->map(fn ($model) => $this->toEntity($model))->toArray();
    }

    /**
     * 保存角色（新增或更新）
     *
     * @param  Role  $role  角色实体
     *
     * @throws EntityNotFoundException
     */
    public function save(Role $role): Role
    {
        $data = [
            'name' => $role->getName(),
            'description' => $role->getDescription(),
            'sort' => $role->getSort(),
            'status' => $role->getStatus()->getValue(),
        ];

        if ($role->getId() !== null) {
            $id = $role->getId()->getValue();
            $affected = RoleModel::query()->whereKey($id)->update($data);
            if ($affected === 0 && ! RoleModel::query()->whereKey($id)->exists()) {
                throw BusinessException::notFound('角色不存在，保存失败');
            }
        } else {
            $model = RoleModel::create($data);
            $role->setId(new RoleId($model->id));
        }

        return $role;
    }

    /**
     * 删除角色
     *
     * @param  int  $id  角色 ID
     */
    public function delete(int $id): bool
    {
        DB::table('role_permissions')->where('role_id', $id)->delete();
        DB::table('admin_user_roles')->where('role_id', $id)->delete();

        return RoleModel::destroy($id) > 0;
    }

    /**
     * 分页查询角色列表
     *
     * @param  array<string, mixed>  $filters  过滤条件
     * @param  int  $page  页码
     * @param  int  $perPage  每页数量
     * @return array{data: array<Role>, total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $query = RoleModel::query()->with('permissions:id');

        if (isset($filters['name'])) {
            $query->where('name', 'like', '%'.$filters['name'].'%');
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

        $data = $models->map(fn ($model) => $this->toEntity($model))->toArray();

        return ['data' => $data, 'total' => $total];
    }

    /**
     * 获取所有启用的角色
     *
     * @return array<Role>
     *
     * @throws DateMalformedStringException
     */
    public function findAllEnabled(): array
    {
        $models = RoleModel::where('status', Status::ENABLED)
            ->with('permissions:id')
            ->orderBy('sort')
            ->get();

        return $models->map(fn ($model) => $this->toEntity($model))->toArray();
    }

    /**
     * 为角色分配权限
     *
     * @param  int  $roleId  角色 ID
     * @param  array<int>  $permissionIds  权限 ID 数组
     */
    public function assignPermissions(int $roleId, array $permissionIds): void
    {
        $model = RoleModel::find($roleId);
        if ($model) {
            $model->permissions()->sync($permissionIds);
        }
    }

    /**
     * 获取角色的权限 ID 列表
     *
     * @param  int  $roleId  角色 ID
     * @return array<int>
     */
    public function getPermissionIds(int $roleId): array
    {
        return $this->getPermissionIdsByRoleIds([$roleId]);
    }

    /**
     * 批量获取多个角色的权限ID列表
     *
     * @param  array<int>  $roleIds
     * @return array<int>
     */
    public function getPermissionIdsByRoleIds(array $roleIds): array
    {
        if (empty($roleIds)) {
            return [];
        }

        return DB::table('role_permissions')
            ->whereIn('role_id', $roleIds)
            ->pluck('permission_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * 将 Model 转换为 Entity
     *
     * @throws DateMalformedStringException
     */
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
        // 优先用预加载的关联取权限 id；未预加载时回退到独立查询避免 N+1
        $permissionIds = $model->relationLoaded('permissions')
            ? $model->permissions->pluck('id')->map(fn ($id): int => (int) $id)->all()
            : $this->getPermissionIds($model->id);

        $role->setPermissionIds($permissionIds);

        return $role;
    }
}
