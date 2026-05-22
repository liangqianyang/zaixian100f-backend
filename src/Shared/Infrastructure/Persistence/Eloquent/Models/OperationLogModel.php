<?php

declare(strict_types=1);

namespace Shared\Infrastructure\Persistence\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;

class OperationLogModel extends Model
{
    protected $table = 'operation_logs';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'business_domain',
        'business_type',
        'business_id',
        'action',
        'description',
        'operator_id',
        'operator_name',
        'target_type',
        'target_id',
        'before_values',
        'after_values',
        'changed_values',
        'ip',
        'user_agent',
        'request_id',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'operator_id' => 'integer',
        'before_values' => 'array',
        'after_values' => 'array',
        'changed_values' => 'array',
    ];
}
