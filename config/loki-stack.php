<?php

/**
 * Loki Stack Factory 配置
 */
return [
    /**
     * 在 LokiStackFactory 中是否启用 Loki
     */
    'enable' => env('LOKI_ENABLE', false),

    /**
     * 是否同时写本地文件日志（全局开关）
     * 当设为 false 时，所有 channel 都不写本地文件
     * 当设为 true 时，可通过 channel 的 with_file 配置单独关闭
     */
    'with_file_handler' => env('LOKI_WITH_FILE', true),

    /**
     * 默认携带的 labels，最少要有一个
     */
    'default_labels' => [
        'project' => 'calculation-middle-platform'
    ],

    /**
     * 使用的 Redis Push 链接，为 null 则使用默认
     */
    'connection' => 'loki'
];
