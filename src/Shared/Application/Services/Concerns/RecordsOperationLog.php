<?php

declare(strict_types=1);

namespace Shared\Application\Services\Concerns;

use Shared\Application\DTOs\RequestActorInfo;
use Shared\Application\Services\OperationLogService;
use Shared\Domain\OperationLogs\OperationAction;
use Shared\Domain\OperationLogs\OperationLogSubjectInterface;

trait RecordsOperationLog
{
    protected function recordOperationLog(
        OperationAction $action,
        ?OperationLogSubjectInterface $before,
        ?OperationLogSubjectInterface $after,
        ?RequestActorInfo $requestInfo
    ): void {
        if ($requestInfo === null) {
            return;
        }

        $this->getOperationLogService()->recordSubjectChange($action, $before, $after, $requestInfo);
    }

    abstract protected function getOperationLogService(): OperationLogService;
}
