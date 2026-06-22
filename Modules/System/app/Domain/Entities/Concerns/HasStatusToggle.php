<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities\Concerns;

use Modules\System\Domain\ValueObjects\Status;

/** 状态开关 trait：为带状态实体提供启用/禁用切换与状态判定。 */
trait HasStatusToggle
{
    /** 置为启用。 */
    public function enable(): void
    {
        $this->status = Status::enabled();
    }

    /** 置为禁用。 */
    public function disable(): void
    {
        $this->status = Status::disabled();
    }

    /** 按状态数值切换启用/禁用。 */
    public function applyStatus(int $value): void
    {
        $value === Status::ENABLED ? $this->enable() : $this->disable();
    }

    /** 是否处于启用状态。 */
    public function isEnabled(): bool
    {
        return $this->status->isEnabled();
    }
}
