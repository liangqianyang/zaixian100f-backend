<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

/**
 * 错误码接口
 *
 * 所有错误码枚举必须实现此接口，便于统一管理和类型约束。
 */
interface ErrorCodeInterface
{
    /**
     * 获取错误码
     */
    public function getCode(): int;

    /**
     * 获取错误信息
     */
    public function getMessage(): string;
}
