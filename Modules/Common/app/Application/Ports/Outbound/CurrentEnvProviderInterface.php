<?php

declare(strict_types=1);

namespace Modules\Common\Application\Ports\Outbound;

use Modules\Common\Domain\ValueObjects\ConfigEnv;

/**
 * 当前运行环境作用域提供者（Application 层对外端口）。
 *
 * Application 层禁止直接使用 Laravel Facade（如 App::environment()），
 * 当前环境由 Infrastructure 实现并通过本端口注入，保持分层纯净。
 */
interface CurrentEnvProviderInterface
{
    /** 返回当前运行环境作用域（common/dev/test/prod）。 */
    public function current(): ConfigEnv;
}
