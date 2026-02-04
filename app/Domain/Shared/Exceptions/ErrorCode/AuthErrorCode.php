<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions\ErrorCode;

use App\Domain\Shared\Exceptions\ErrorCodeInterface;

/**
 * 认证授权错误码 (11xxxx)
 *
 * 错误码结构: [模块代码 2位][子模块 2位][错误序号 2位]
 * - 模块代码: 11 (认证授权)
 * - 子模块: 00 (通用认证), 01 (Token相关), 02 (权限相关)
 *
 * 使用示例:
 * throw new BusinessException(AuthErrorCode::INVALID_CREDENTIALS);
 * throw new BusinessException(AuthErrorCode::TOKEN_EXPIRED);
 */
enum AuthErrorCode: int implements ErrorCodeInterface
{
    // ==================== 登录认证 (1100xx) ====================
    case INVALID_CREDENTIALS = 110001;  // 用户名或密码错误
    case ACCOUNT_DISABLED = 110002;     // 账号已禁用
    case ACCOUNT_LOCKED = 110003;       // 账号已锁定
    case ACCOUNT_NOT_FOUND = 110004;    // 账号不存在
    case PASSWORD_EXPIRED = 110005;     // 密码已过期
    case LOGIN_FAILED = 110006;         // 登录失败

    // ==================== Token相关 (1101xx) ====================
    case TOKEN_INVALID = 110101;        // Token无效
    case TOKEN_EXPIRED = 110102;        // Token已过期
    case TOKEN_REFRESH_FAILED = 110103; // Token刷新失败
    case TOKEN_NOT_PROVIDED = 110104;   // 未提供Token
    case TOKEN_BLACKLISTED = 110105;    // Token已被加入黑名单

    // ==================== 权限相关 (1102xx) ====================
    case PERMISSION_DENIED = 110201;    // 无操作权限
    case ROLE_NOT_FOUND = 110202;       // 角色不存在
    case INSUFFICIENT_PRIVILEGES = 110203; // 权限不足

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
            self::INVALID_CREDENTIALS => '用户名或密码错误',
            self::ACCOUNT_DISABLED => '账号已禁用',
            self::ACCOUNT_LOCKED => '账号已锁定',
            self::ACCOUNT_NOT_FOUND => '账号不存在',
            self::PASSWORD_EXPIRED => '密码已过期，请修改密码',
            self::LOGIN_FAILED => '登录失败',
            self::TOKEN_INVALID => 'Token无效',
            self::TOKEN_EXPIRED => 'Token已过期，请重新登录',
            self::TOKEN_REFRESH_FAILED => 'Token刷新失败',
            self::TOKEN_NOT_PROVIDED => '未提供认证Token',
            self::TOKEN_BLACKLISTED => 'Token已失效',
            self::PERMISSION_DENIED => '没有操作权限',
            self::ROLE_NOT_FOUND => '角色不存在',
            self::INSUFFICIENT_PRIVILEGES => '权限不足',
        };
    }
}
