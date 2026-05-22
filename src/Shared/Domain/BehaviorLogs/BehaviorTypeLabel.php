<?php

declare(strict_types=1);

namespace Shared\Domain\BehaviorLogs;

final class BehaviorTypeLabel
{
    public static function resolve(string $behaviorType): string
    {
        return BehaviorType::tryFrom($behaviorType)?->label() ?? $behaviorType;
    }
}
