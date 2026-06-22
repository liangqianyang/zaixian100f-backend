<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities\Concerns;

use Shared\Domain\OperationLogs\BusinessDomain;

/**
 * 系统模块操作日志主体 trait：声明主体归属于系统业务域，
 * 并以实体 id 字符串化作为操作日志目标 id。
 */
trait SystemOperationLogSubject
{
    /** 操作日志所属业务域：固定为 SYSTEM。 */
    public function operationLogBusinessDomain(): BusinessDomain
    {
        return BusinessDomain::SYSTEM;
    }

    /** 操作日志目标 id：实体尚未持久化（无 id）时返回 null。 */
    public function operationLogTargetId(): ?string
    {
        return $this->id === null ? null : (string) $this->id->getValue();
    }
}
