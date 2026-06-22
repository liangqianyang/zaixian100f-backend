<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities\Concerns;

use Shared\Domain\ValueObjects\DomainIdInterface;

/** 身份标识 trait：为实体提供不可变的 id 注入（仅允许在持久化后设置一次）。 */
trait HasIdentity
{
    /** 设置主键 id；id 已存在时抛 LogicException，防止重复回填。 */
    public function setId(DomainIdInterface $id): void
    {
        if ($this->id !== null) {
            throw new \LogicException(static::ENTITY_LABEL.'ID不能重复设置');
        }

        $this->id = $id;
    }
}
