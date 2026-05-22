<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities\Concerns;

use Modules\System\Domain\ValueObjects\Status;

trait HasStatusToggle
{
    public function enable(): void
    {
        $this->status = Status::enabled();
    }

    public function disable(): void
    {
        $this->status = Status::disabled();
    }

    public function applyStatus(int $value): void
    {
        $value === Status::ENABLED ? $this->enable() : $this->disable();
    }

    public function isEnabled(): bool
    {
        return $this->status->isEnabled();
    }
}
