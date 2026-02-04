<?php

declare(strict_types=1);

return [
    /*
     * Casbin 模型配置文件路径
     */
    'model' => config_path('casbin/rbac_model.conf'),

    /*
     * 数据库适配器配置
     */
    'adapter' => [
        'class' => \Modules\System\Infrastructure\Authorization\DatabaseAdapter::class,
    ],

    /*
     * 是否启用缓存
     */
    'cache' => [
        'enabled' => env('CASBIN_CACHE_ENABLED', false),
        'ttl' => env('CASBIN_CACHE_TTL', 3600),
    ],
];
