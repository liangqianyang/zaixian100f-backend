<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions\ErrorCode;

use App\Domain\Shared\Exceptions\ErrorCodeInterface;

/**
 * 系统通用错误码 (10xxxx)
 *
 * 错误码结构: [模块代码 2位][子模块 2位][错误序号 2位]
 * - 模块代码: 10 (系统通用)
 * - 子模块: 00 (通用)
 *
 * 使用示例:
 * throw new BusinessException(SystemErrorCode::PARAM_INVALID);
 * throw new BusinessException(SystemErrorCode::DATA_NOT_FOUND, '用户不存在');
 */
enum SystemErrorCode: int implements ErrorCodeInterface
{
    // ==================== 通用错误 (1000xx) ====================
    case PARAM_INVALID = 100001;        // 参数校验失败
    case DATA_NOT_FOUND = 100002;       // 数据不存在
    case DATA_ALREADY_EXISTS = 100003;  // 数据已存在
    case OPERATION_FAILED = 100004;     // 操作失败
    case SERVICE_BUSY = 100005;         // 服务繁忙
    case DATA_INVALID = 100006;         // 数据格式错误
    case REQUEST_TOO_FREQUENT = 100007; // 请求过于频繁
    case FILE_UPLOAD_FAILED = 100008;   // 文件上传失败
    case FILE_TYPE_NOT_ALLOWED = 100009; // 文件类型不允许
    case FILE_SIZE_EXCEEDED = 100010;   // 文件大小超限

    // ==================== 数据库错误 (1001xx) ====================
    case DB_QUERY_ERROR = 100101;       // 数据库查询错误
    case DB_INSERT_ERROR = 100102;      // 数据库插入错误
    case DB_UPDATE_ERROR = 100103;      // 数据库更新错误
    case DB_DELETE_ERROR = 100104;      // 数据库删除错误

    /**
     * 获取错误码
     */
    public function getCode(): int
    {
        return $this->value;
    }

    /**
     * 获取错误信息
     */
    public function getMessage(): string
    {
        return match ($this) {
            self::PARAM_INVALID => '参数校验失败',
            self::DATA_NOT_FOUND => '数据不存在',
            self::DATA_ALREADY_EXISTS => '数据已存在',
            self::OPERATION_FAILED => '操作失败',
            self::SERVICE_BUSY => '服务繁忙，请稍后重试',
            self::DATA_INVALID => '数据格式错误',
            self::REQUEST_TOO_FREQUENT => '请求过于频繁，请稍后重试',
            self::FILE_UPLOAD_FAILED => '文件上传失败',
            self::FILE_TYPE_NOT_ALLOWED => '文件类型不允许',
            self::FILE_SIZE_EXCEEDED => '文件大小超出限制',
            self::DB_QUERY_ERROR => '数据库查询错误',
            self::DB_INSERT_ERROR => '数据库插入错误',
            self::DB_UPDATE_ERROR => '数据库更新错误',
            self::DB_DELETE_ERROR => '数据库删除错误',
        };
    }
}
