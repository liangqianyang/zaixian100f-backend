<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Persistence\Eloquent\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * 角色模型
 *
 * @property int $id
 * @property string $name
 * @property string $description
 * @property int $sort
 * @property int $status
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class RoleModel extends Model
{
    protected $table = 'roles';

    protected $fillable = [
        'name',
        'description',
        'sort',
        'status',
    ];

    protected $casts = [
        'sort' => 'integer',
        'status' => 'integer',
    ];

    /**
     * 权限关联
     */
    public function permissions(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            PermissionModel::class,
            'role_permissions',
            'role_id',
            'permission_id'
        );
    }

    /**
     * 用户关联
     */
    public function adminUsers(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            AdminUserModel::class,
            'admin_user_roles',
            'role_id',
            'admin_user_id'
        );
    }
}
