<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Persistence\Eloquent\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * 菜单模型
 *
 * @property int $id
 * @property int $parent_id
 * @property string $code
 * @property string $name
 * @property int $type
 * @property string $route_name
 * @property string $path
 * @property string $component
 * @property string $redirect
 * @property string $icon
 * @property string $right_icon
 * @property string $enter_transition
 * @property string $leave_transition
 * @property string $active_menu
 * @property bool $is_show
 * @property bool $show_parent
 * @property bool $is_cache
 * @property bool $is_tab
 * @property bool $is_affix
 * @property string $iframe_url
 * @property bool $iframe_loading
 * @property int $sort
 * @property int $status
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class MenuModel extends Model
{
    protected $table = 'menus';

    protected $fillable = [
        'parent_id',
        'code',
        'name',
        'type',
        'route_name',
        'path',
        'component',
        'redirect',
        'icon',
        'right_icon',
        'enter_transition',
        'leave_transition',
        'active_menu',
        'is_show',
        'show_parent',
        'is_cache',
        'is_tab',
        'is_affix',
        'iframe_url',
        'iframe_loading',
        'sort',
        'status',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'type' => 'integer',
        'is_show' => 'boolean',
        'show_parent' => 'boolean',
        'is_cache' => 'boolean',
        'is_tab' => 'boolean',
        'is_affix' => 'boolean',
        'iframe_loading' => 'boolean',
        'sort' => 'integer',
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
