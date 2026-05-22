<?php

namespace Shared\Infrastructure\Logger;

use Illuminate\Log\ParsesLogConfiguration;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Logger;

/**
 * 这是一个组合 Laravel 原 daily 日志与 Loki Redis 推送日志的工厂类
 *
 * 通过指定为 custom 驱动，并使用此类可以简单的配置出一个包含 daily 与 loki 两个日志的 channel。
 * 使用 Loki 时，本地文件日志就没必要保留太久了，建议保留默认。
 *
 * 配置示例：
 * 'daily' => [
 *     'driver' => 'custom',
 *     'via' => LokiStackFactory::class,
 *     'filename' => 'laravel.log',
 *     'level' => env('LOG_LEVEL', 'debug'),
 *     'days' => 14,
 *     'with_file' => true, // 可选：覆盖全局 LOKI_WITH_FILE 配置
 * ],
 */
class LokiStackFactory
{
    use ParsesLogConfiguration;

    /**
     * @param  array{filename: string, level: string, days: int, permission: int, name: ?string, with_file: ?bool}  $config
     */
    public function __invoke(array $config): Logger
    {
        $level = $this->level($config);
        $bubble = $config['bubble'] ?? true;

        $loki = config('loki-stack');

        $handlers = [];

        // 判断是否写本地文件
        // 全局开关关闭时，不写本地文件；全局开关开启时，以 channel 配置为准
        $globalWithFile = $loki['with_file_handler'];
        $withFile = $globalWithFile && ($config['with_file'] ?? true);

        if ($withFile) {
            $handlers[] = new RotatingFileHandler(
                storage_path('logs/'.$config['filename']),
                $config['days'] ?? 7,
                $level,
                $bubble,
                $config['permission'] ?? 0660,
                $config['locking'] ?? false
            );
        }

        // Loki
        if ($loki['enable']) {
            $labels = array_merge($loki['default_labels'], ['filename' => $config['filename']]);
            $handlers[] = new LokiRedisHandler($level, $bubble, $labels, $loki['connection']);
        }

        return new Logger($this->parseChannel($config), $handlers);
    }

    protected function getFallbackChannelName(): string
    {
        return app()->bound('env') ? app()->environment() : 'production';
    }
}
