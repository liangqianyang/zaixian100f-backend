<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities\Concerns;

use Shared\Domain\OperationLogs\BusinessDomain;

trait SystemOperationLogSubject
{
    public function operationLogBusinessDomain(): BusinessDomain
    {
        return BusinessDomain::SYSTEM;
    }

    public function operationLogTargetId(): ?string
    {
        return $this->id === null ? null : (string) $this->id->getValue();
    }
}
