<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Persistence\Eloquent\Models;

use Carbon\Carbon;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;

/**
 * 后台用户模型
 *
 * @property int $id
 * @property string $username
 * @property string $password
 * @property string $realname
 * @property string $email
 * @property string $phone
 * @property string $avatar
 * @property int $status
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class AdminUserModel extends Authenticatable implements JWTSubject
{
    protected $table = 'admin_users';

    protected $fillable = [
        'username',
        'password',
        'realname',
        'email',
        'phone',
        'avatar',
        'status',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    /**
     * 获取JWT标识符
     */
    public function getJWTIdentifier(): mixed
    {
        return $this->getKey();
    }

    /**
     * 获取JWT自定义声明
     *
     * @return array<string, mixed>
     */
    public function getJWTCustomClaims(): array
    {
        return [];
    }

    /**
     * 角色关联
     */
    public function roles(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            RoleModel::class,
            'admin_user_roles',
            'admin_user_id',
            'role_id'
        );
    }
}
