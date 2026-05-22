<?php

return [
    App\Providers\AppServiceProvider::class,
    Shared\Providers\SharedServiceProvider::class,
    // System 模块已迁移到 Modules/System，通过 nwidart/laravel-modules 自动加载
];
