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
    /** 使用 Laravel Hash 门面生成密码哈希。 */
    public function make(string $plainPassword): string
    {
        return Hash::make($plainPassword);
    }

    /** 使用 Laravel Hash 门面校验明文密码与哈希是否匹配。 */
    public function check(string $plainPassword, string $hashedPassword): bool
    {
        return Hash::check($plainPassword, $hashedPassword);
    }
}
