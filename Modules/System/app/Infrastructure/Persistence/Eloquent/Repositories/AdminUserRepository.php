<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Persistence\Eloquent\Repositories;

use Modules\System\Domain\Entities\AdminUser;
use Modules\System\Domain\Repositories\AdminUserRepositoryInterface;
use Modules\System\Domain\ValueObjects\UserId;
use Modules\System\Domain\ValueObjects\Email;
use Modules\System\Domain\ValueObjects\Phone;
use Modules\System\Domain\ValueObjects\Password;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\AdminUserModel;
use DateTimeImmutable;

/**
 * 后台用户仓储实现
 */
class AdminUserRepository implements AdminUserRepositoryInterface
{
    public function findById(int $id): ?AdminUser
    {
        $model = AdminUserModel::find($id);
        return $model ? $this->toEntity($model) : null;
    }

    public function findByUsername(string $username): ?AdminUser
    {
        $model = AdminUserModel::where('username', $username)->first();
        return $model ? $this->toEntity($model) : null;
    }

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
            $model = AdminUserModel::find($user->getId()->getValue());
            if ($model) {
                $model->update($data);
            }
        } else {
            $model = AdminUserModel::create($data);
            $user->setId(new UserId($model->id));
        }

        return $user;
    }

    public function delete(int $id): bool
    {
        return AdminUserModel::destroy($id) > 0;
    }

    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $query = AdminUserModel::query();

        if (isset($filters['username'])) {
            $query->where('username', 'like', '%' . $filters['username'] . '%');
        }

        if (isset($filters['realname'])) {
            $query->where('realname', 'like', '%' . $filters['realname'] . '%');
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $total = $query->count();
        $models = $query->orderBy('id', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $data = $models->map(fn($model) => $this->toEntity($model))->toArray();

        return ['data' => $data, 'total' => $total];
    }

    public function existsByUsername(string $username, ?int $excludeId = null): bool
    {
        $query = AdminUserModel::where('username', $username);
        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }
        return $query->exists();
    }

    public function assignRoles(int $userId, array $roleIds): void
    {
        $model = AdminUserModel::find($userId);
        if ($model) {
            $model->roles()->sync($roleIds);
        }
    }

    public function getRoleIds(int $userId): array
    {
        $model = AdminUserModel::find($userId);
        if (!$model) {
            return [];
        }
        return $model->roles()->pluck('roles.id')->toArray();
    }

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
        $user->setRoleIds($this->getRoleIds($model->id));

        return $user;
    }
}
