<?php

declare(strict_types=1);

namespace Shared\Domain\OperationLogs;

interface OperationLogSubjectInterface
{
    public function operationLogBusinessDomain(): BusinessDomain;

    public function operationLogBusinessType(): string;

    public function operationLogTargetType(): string;

    public function operationLogTargetLabel(): string;

    public function operationLogTargetId(): ?string;

    public function operationLogTargetName(): string;

    /**
     * @return array<string, mixed>
     */
    public function operationLogValues(): array;
}
