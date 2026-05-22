<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Security;

use Illuminate\Support\Facades\Hash;
use Modules\System\Domain\Contracts\PasswordHasherInterface;

/**
 * Laravel 密码哈希实现
 */
class LaravelPasswordHasher implements PasswordHasherInterface
{
    public function make(string $plainPassword): string
    {
        return Hash::make($plainPassword);
    }

    public function check(string $plainPassword, string $hashedPassword): bool
    {
        return Hash::check($plainPassword, $hashedPassword);
    }
}
