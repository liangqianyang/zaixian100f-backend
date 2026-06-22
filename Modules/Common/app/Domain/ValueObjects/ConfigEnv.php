<?php

declare(strict_types=1);

namespace Modules\Common\Domain\ValueObjects;

/**
 * 配置环境作用域。
 *
 * 读取时：当前环境优先，查不到回退 Common。
 */
enum ConfigEnv: int
{
    case Common = 0;
    case Dev = 1;
    case Test = 2;
    case Prod = 3;

    /** 获取环境的中文展示名 */
    public function label(): string
    {
        return match ($this) {
            self::Common => '通用',
            self::Dev => '开发',
            self::Test => '测试',
            self::Prod => '生产',
        };
    }

    /**
     * 由应用环境字符串(APP_ENV)解析。
     */
    public static function fromAppEnv(string $appEnv): self
    {
        return match (strtolower($appEnv)) {
            'prod', 'production' => self::Prod,
            'test', 'testing' => self::Test,
            'dev', 'development' => self::Dev,
            default => self::Common,
        };
    }

    /**
     * 读取时的回退顺序：当前环境 → Common。
     *
     * @return self[]
     */
    public function fallbackChain(): array
    {
        return $this === self::Common ? [self::Common] : [$this, self::Common];
    }
}
