<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Persistence\Eloquent\Repositories;

use DateMalformedStringException;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Modules\System\Domain\Entities\AdminUser;
use Modules\System\Domain\Repositories\AdminUserRepositoryInterface;
use Modules\System\Domain\ValueObjects\Email;
use Modules\System\Domain\ValueObjects\Password;
use Modules\System\Domain\ValueObjects\Phone;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Domain\ValueObjects\UserId;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\AdminUserModel;
use Shared\Domain\Exceptions\BusinessException;
use Shared\Domain\Exceptions\EntityNotFoundException;

/**
 * 后台用户仓储实现
 */
class AdminUserRepository implements AdminUserRepositoryInterface
{
    /**
     * 根据ID查找用户
     */
    public function findById(int $id): ?AdminUser
    {
        $model = AdminUserModel::with('roles:id')->find($id);

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * 根据用户名查找用户
     */
    public function findByUsername(string $username): ?AdminUser
    {
        $model = AdminUserModel::with('roles:id')->where('username', $username)->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * 保存用户（新增或更新）
     *
     * @throws EntityNotFoundException
     */
    public function save(AdminUser $user): AdminUser
    {
        $data = [
            'username' => $user->getUsername(),
            'password' => $user->getPassword()->getValue(),
            'realname' => $user->getRealname(),
            'email' => $user->getEmail()->getValue(),
            'phone' => $user->getPhone()->getValue(),
            'avatar' => $user->getAvatar(),
            'status' => $user->getStatus()->getValue(),
        ];

        if ($user->getId() !== null) {
            $id = $user->getId()->getValue();
            $affected = AdminUserModel::query()->whereKey($id)->update($data);
            if ($affected === 0 && ! AdminUserModel::query()->whereKey($id)->exists()) {
                throw BusinessException::notFound('用户不存在，保存失败');
            }
        } else {
            $model = AdminUserModel::create($data);
            $user->setId(new UserId($model->id));
        }

        return $user;
    }

    /**
     * 删除用户
     */
    public function delete(int $id): bool
    {
        return AdminUserModel::destroy($id) > 0;
    }

    /**
     * 分页查询用户列表
     *
     * @param  array<string, mixed>  $filters
     * @return array{data: AdminUser[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $query = AdminUserModel::query()->with('roles:id');

        if (isset($filters['username'])) {
            $query->where('username', 'like', '%'.$filters['username'].'%');
        }

        if (isset($filters['realname'])) {
            $query->where('realname', 'like', '%'.$filters['realname'].'%');
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $total = $query->count();
        $models = $query->orderBy('id', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $data = $models->map(fn ($model) => $this->toEntity($model))->toArray();

        return ['data' => $data, 'total' => $total];
    }

    /**
     * 检查用户名是否存在
     */
    public function existsByUsername(string $username, ?int $excludeId = null): bool
    {
        $query = AdminUserModel::where('username', $username);
        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * 为用户分配角色
     *
     * @param  array<int>  $roleIds
     */
    public function assignRoles(int $userId, array $roleIds): void
    {
        $model = AdminUserModel::find($userId);
        if ($model) {
            $model->roles()->sync($roleIds);
        }
    }

    /**
     * 获取用户的角色ID列表
     *
     * @return array<int>
     */
    public function getRoleIds(int $userId): array
    {
        return DB::table('admin_user_roles')
            ->where('admin_user_id', $userId)
            ->pluck('role_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * 将 Eloquent 模型转换为实体
     *
     * @throws DateMalformedStringException
     */
    private function toEntity(AdminUserModel $model): AdminUser
    {
        $user = new AdminUser(
            $model->username,
            Password::fromHash($model->password),
            $model->realname,
            new Email($model->email),
            new Phone($model->phone),
            $model->avatar,
            new Status($model->status)
        );

        $user->setId(new UserId($model->id));
        $user->setCreatedAt(new DateTimeImmutable($model->created_at->toDateTimeString()));
        $user->setUpdatedAt(new DateTimeImmutable($model->updated_at->toDateTimeString()));
        // 优先用预加载的关联取角色 id；未预加载时回退到独立查询避免 N+1
        $roleIds = $model->relationLoaded('roles')
            ? $model->roles->pluck('id')->map(fn ($id): int => (int) $id)->all()
            : $this->getRoleIds($model->id);

        $user->setRoleIds($roleIds);

        return $user;
    }
}
