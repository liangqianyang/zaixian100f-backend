<?php

declare(strict_types=1);

namespace Modules\System\Tests\Support;

use Modules\System\Domain\Contracts\PasswordHasherInterface;

class FakePasswordHasher implements PasswordHasherInterface
{
    public function make(string $plainPassword): string
    {
        return 'fake-hash:'.$plainPassword;
    }

    public function check(string $plainPassword, string $hashedPassword): bool
    {
        return $hashedPassword === $this->make($plainPassword);
    }
}
