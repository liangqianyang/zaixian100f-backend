<?php

declare(strict_types=1);

namespace Modules\System\Domain\Contracts;

/**
 * 密码哈希服务
 */
interface PasswordHasherInterface
{
    /**
     * 生成密码哈希
     */
    public function make(string $plainPassword): string;

    /**
     * 校验明文密码和哈希值是否匹配
     */
    public function check(string $plainPassword, string $hashedPassword): bool;
}
