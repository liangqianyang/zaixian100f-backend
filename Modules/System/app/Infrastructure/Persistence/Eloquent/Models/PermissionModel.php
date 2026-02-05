<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Persistence\Eloquent\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * 权限模型
 *
 * @property int $id
 * @property int $menu_id
 * @property string $name
 * @property string $code
 * @property string $description
 * @property int $type
 * @property string $path
 * @property string $method
 * @property int $sort
 * @property int $status
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class PermissionModel extends Model
{
    protected $table = 'permissions';

    protected $fillable = [
        'menu_id',
        'name',
        'code',
        'description',
        'type',
        'path',
        'method',
        'sort',
        'status',
    ];

    protected $casts = [
        'menu_id' => 'integer',
        'type' => 'integer',
        'sort' => 'integer',
        'status' => 'integer',
    ];

    /**
     * 关联菜单
     */
    public function menu(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(MenuModel::class, 'menu_id');
    }

    /**
     * 角色关联
     */
    public function roles(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            RoleModel::class,
            'role_permissions',
            'permission_id',
            'role_id'
        );
    }
}
