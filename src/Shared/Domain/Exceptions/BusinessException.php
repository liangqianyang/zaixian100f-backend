<?php

declare(strict_types=1);

namespace Shared\Domain\Exceptions;

use Exception;
use Shared\Domain\Exceptions\ErrorCode\ErrorCodeRegistry;
use Throwable;

/**
 * 业务异常抽象基类
 *
 * 统一的业务异常类，只允许传入已注册的错误码枚举。
 * getLogLevel() 默认返回 null（不记录应用日志），由子类按需覆盖：WarningException → warning、
 * ErrorException → error；EntityNotFoundException 等校验类继承默认值保持静默。
 * 各场景的快捷构造已下沉到对应子类。
 *
 * @see WarningException 鉴权类可预期错误（记 warning）
 * @see ErrorException 系统异常（记 error）
 */
abstract class BusinessException extends Exception
{
    /**
     * 业务错误码
     */
    protected int $businessCode;

    /**
     * 附加数据
     */
    protected mixed $data;

    /**
     * HTTP 状态码
     */
    protected int $httpStatusCode;

    /**
     * 构造函数
     *
     * @param  ErrorCodeInterface  $code  错误码枚举
     * @param  string|null  $message  自定义错误消息（为空则使用枚举默认消息）
     * @param  mixed  $data  附加数据
     * @param  int  $httpStatusCode  HTTP 状态码
     * @param  Throwable|null  $previous  上一个异常
     */
    public function __construct(
        ErrorCodeInterface $code,
        ?string $message = null,
        mixed $data = null,
        int $httpStatusCode = 400,
        ?Throwable $previous = null
    ) {
        ErrorCodeRegistry::assertRegistered($code);

        $this->businessCode = $code->getCode();
        $message = $message ?? $code->getMessage();

        $this->data = $data;
        $this->httpStatusCode = ErrorCodeRegistry::httpStatusFor($code, $httpStatusCode);

        parent::__construct($message, $this->businessCode, $previous);
    }

    /**
     * 日志级别:null 表示不记录应用日志(基类默认静默),
     * 由子类按需覆盖:WarningException → 'warning',ErrorException → 'error'。
     */
    public function getLogLevel(): ?string
    {
        return null;
    }

    /**
     * 获取业务错误码
     */
    public function getBusinessCode(): int
    {
        return $this->businessCode;
    }

    /**
     * 获取附加数据
     */
    public function getData(): mixed
    {
        return $this->data;
    }

    /**
     * 获取 HTTP 状态码
     */
    public function getHttpStatusCode(): int
    {
        return $this->httpStatusCode;
    }

    /**
     * 转换为数组格式 (用于JSON响应)
     */
    public function toArray(): array
    {
        return [
            'code' => $this->businessCode,
            'message' => $this->getMessage(),
            'data' => $this->data,
        ];
    }

    /** 快捷构造:参数校验失败(不记日志)。 */
    public static function paramInvalid(?string $message = null, mixed $data = null): InvalidInputException
    {
        return new InvalidInputException($message, $data);
    }

    /** 快捷构造:数据不存在(不记日志,响应 404)。 */
    public static function notFound(?string $message = null): EntityNotFoundException
    {
        return new EntityNotFoundException($message);
    }

    /** 快捷构造:数据已存在(不记日志)。 */
    public static function alreadyExists(?string $message = null): DuplicateEntityException
    {
        return new DuplicateEntityException($message);
    }
}
