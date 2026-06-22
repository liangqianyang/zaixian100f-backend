<?php

declare(strict_types=1);

use Modules\Common\Application\Services\ConfigService;

if (! function_exists('setting')) {
    /**
     * 读取系统配置（统一入口）。点号路径：setting('oss.access_key_id')。
     *
     * 全项目第三方密钥/业务配置一律走这里，禁止再用 env() 或代码常量。
     */
    function setting(string $path, mixed $default = null): mixed
    {
        $parts = explode('.', $path, 2);
        if (count($parts) < 2 || $parts[0] === '' || $parts[1] === '') {
            return $default;
        }

        return app(ConfigService::class)->get($parts[0], $parts[1], $default);
    }
}
