<?php

declare(strict_types=1);

namespace Modules\Common\Infrastructure\Support;

use Illuminate\Support\Facades\App;
use Modules\Common\Application\Ports\Outbound\CurrentEnvProviderInterface;
use Modules\Common\Domain\ValueObjects\ConfigEnv;

/**
 * 当前环境提供者：基于 Laravel 的 App::environment() 实现。
 *
 * Facade 只允许出现在 Infrastructure 层，Application 通过端口消费。
 */
class CurrentEnvProvider implements CurrentEnvProviderInterface
{
    /** 由 APP_ENV 解析当前运行环境作用域。 */
    public function current(): ConfigEnv
    {
        return ConfigEnv::fromAppEnv(App::environment());
    }
}
