<?php

declare(strict_types=1);

namespace Shared\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;

class BehaviorLogModel extends Model
{
    protected $table = 'behavior_logs';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'action_name',
        'action_label',
        'user_id',
        'user_name',
        'path',
        'method',
        'status_code',
        'request_id',
        'data',
        'ip',
        'user_agent',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'user_id' => 'integer',
        'status_code' => 'integer',
    ];
}
