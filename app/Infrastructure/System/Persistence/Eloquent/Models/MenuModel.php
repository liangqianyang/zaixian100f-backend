<?php

declare(strict_types=1);

namespace App\Infrastructure\System\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 菜单模型
 *
 * @property int $id
 * @property int $parent_id
 * @property string $code
 * @property string $name
 * @property string $path
 * @property string $component
 * @property string $icon
 * @property int $sort
 * @property int $type
 * @property int $status
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class MenuModel extends Model
{
    protected $table = 'menus';

    protected $fillable = [
        'parent_id',
        'code',
        'name',
        'path',
        'component',
        'icon',
        'sort',
        'type',
        'status',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'sort' => 'integer',
        'type' => 'integer',
        'status' => 'integer',
    ];

    /**
     * 父级菜单
     */
    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * 子菜单
     */
    public function children(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort');
    }

    /**
     * 关联权限
     */
    public function permissions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PermissionModel::class, 'menu_id');
    }
}
