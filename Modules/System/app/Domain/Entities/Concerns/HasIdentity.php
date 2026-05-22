<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities\Concerns;

use Shared\Domain\ValueObjects\DomainIdInterface;

trait HasIdentity
{
    public function setId(DomainIdInterface $id): void
    {
        if ($this->id !== null) {
            throw new \LogicException(static::ENTITY_LABEL.'ID不能重复设置');
        }

        $this->id = $id;
    }
}
