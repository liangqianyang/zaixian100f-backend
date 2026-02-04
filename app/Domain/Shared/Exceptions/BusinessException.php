<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use Exception;
use Throwable;

/**
 * 业务异常抽象基类
 *
 * 统一的业务异常类，支持传入错误码枚举或自定义错误码。
 * 子类通过实现 getLogLevel() 方法来区分日志级别。
 *
 * @see WarningException 警告级异常（参数校验、业务规则等可预期错误）
 * @see ErrorException 错误级异常（系统异常、数据库错误等需要关注的错误）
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
     * @param ErrorCodeInterface|int $code 错误码枚举或整数错误码
     * @param string|null $message 自定义错误消息（为空则使用枚举默认消息）
     * @param mixed $data 附加数据
     * @param int $httpStatusCode HTTP 状态码
     * @param Throwable|null $previous 上一个异常
     */
    public function __construct(
        ErrorCodeInterface|int $code,
        ?string $message = null,
        mixed $data = null,
        int $httpStatusCode = 400,
        ?Throwable $previous = null
    ) {
        if ($code instanceof ErrorCodeInterface) {
            $this->businessCode = $code->getCode();
            $message = $message ?? $code->getMessage();
        } else {
            $this->businessCode = $code;
            $message = $message ?? '操作失败';
        }

        $this->data = $data;
        $this->httpStatusCode = $this->determineHttpStatusCode($httpStatusCode);

        parent::__construct($message, $this->businessCode, $previous);
    }

    /**
     * 获取日志级别
     *
     * @return string 'warning' | 'error'
     */
    abstract public function getLogLevel(): string;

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

    /**
     * 根据业务错误码确定 HTTP 状态码
     */
    protected function determineHttpStatusCode(int $default): int
    {
        // 认证相关错误 (11xxxx) 返回 401
        if ($this->businessCode >= 110000 && $this->businessCode < 110200) {
            return 401;
        }

        // 权限相关错误 (1102xx) 返回 403
        if ($this->businessCode >= 110200 && $this->businessCode < 110300) {
            return 403;
        }

        // 数据不存在 返回 404
        if ($this->businessCode === 100002) {
            return 404;
        }

        return $default;
    }

    /**
     * 快捷方法: 参数校验失败 (Warning级别)
     */
    public static function paramInvalid(?string $message = null, mixed $data = null): WarningException
    {
        return new WarningException(100001, $message ?? '参数校验失败', $data);
    }

    /**
     * 快捷方法: 数据不存在 (Warning级别)
     */
    public static function notFound(?string $message = null): WarningException
    {
        return new WarningException(100002, $message ?? '数据不存在', null, 404);
    }

    /**
     * 快捷方法: 数据已存在 (Warning级别)
     */
    public static function alreadyExists(?string $message = null): WarningException
    {
        return new WarningException(100003, $message ?? '数据已存在');
    }

    /**
     * 快捷方法: 操作失败 (Error级别)
     */
    public static function operationFailed(?string $message = null): ErrorException
    {
        return new ErrorException(100004, $message ?? '操作失败');
    }

    /**
     * 快捷方法: 无权限 (Warning级别)
     */
    public static function forbidden(?string $message = null): WarningException
    {
        return new WarningException(110201, $message ?? '没有操作权限', null, 403);
    }

    /**
     * 快捷方法: 未认证 (Warning级别)
     */
    public static function unauthorized(?string $message = null): WarningException
    {
        return new WarningException(110101, $message ?? 'Token无效', null, 401);
    }

    /**
     * 快捷方法: 数据库错误 (Error级别)
     */
    public static function dbError(?string $message = null): ErrorException
    {
        return new ErrorException(100101, $message ?? '数据库操作错误', null, 500);
    }

    /**
     * 快捷方法: 服务繁忙 (Error级别)
     */
    public static function serviceBusy(?string $message = null): ErrorException
    {
        return new ErrorException(100005, $message ?? '服务繁忙，请稍后重试', null, 503);
    }
}

