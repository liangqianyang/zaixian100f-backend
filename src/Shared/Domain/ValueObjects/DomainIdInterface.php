<?php

declare(strict_types=1);

namespace Shared\Domain\ValueObjects;

interface DomainIdInterface
{
    public function getValue(): int;
}
