<?php

declare(strict_types=1);

namespace Modules\Common\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 系统配置模型
 *
 * @property int $id
 * @property int $env
 * @property string $group
 * @property string $key
 * @property string|null $value
 * @property bool $is_secret
 * @property int $type
 * @property string $description
 */
class ConfigModel extends Model
{
    // 配置表名
    protected $table = 'configs';

    // 允许批量赋值的字段
    protected $fillable = [
        'env',
        'group',
        'key',
        'value',
        'is_secret',
        'type',
        'description',
    ];

    // 字段类型转换（env/type 落库为枚举整型，is_secret 为布尔）
    protected $casts = [
        'env' => 'integer',
        'is_secret' => 'boolean',
        'type' => 'integer',
    ];
}
