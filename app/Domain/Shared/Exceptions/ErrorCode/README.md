# 业务错误码规范

本文档定义了项目的业务错误码规范，供开发人员参考和维护。

## 错误码结构

采用 **6位数** 错误码结构：

```
[模块代码 2位][子模块 2位][错误序号 2位]
     10          00          01
```

- **模块代码** (10-99): 标识业务模块
- **子模块** (00-99): 模块内的功能分组
- **错误序号** (01-99): 具体错误编号

## 模块分配表

| 模块代码 | 模块名称 | 说明 | 错误码范围 |
|---------|---------|------|-----------|
| 10 | 系统通用 | 参数校验、通用错误 | 100001 - 109999 |
| 11 | 认证授权 | 登录、Token、权限 | 110001 - 119999 |
| 12 | 用户管理 | 管理员、角色、菜单 | 120001 - 129999 |
| 20 | 视频模块 | 视频上传、转码、播放 | 200001 - 209999 |
| 30 | 题库模块 | 题目、分类、标签 | 300001 - 309999 |
| 40 | 考试模块 | 试卷、考试、成绩 | 400001 - 409999 |
| 50-89 | 预留 | 未来业务扩展 | 500001 - 899999 |
| 90 | 第三方服务 | 外部API调用错误 | 900001 - 909999 |

## 已定义错误码

### 系统通用错误 (10xxxx)

| 错误码 | 常量名 | 说明 |
|-------|-------|------|
| 100001 | PARAM_INVALID | 参数校验失败 |
| 100002 | DATA_NOT_FOUND | 数据不存在 |
| 100003 | DATA_ALREADY_EXISTS | 数据已存在 |
| 100004 | OPERATION_FAILED | 操作失败 |
| 100005 | SERVICE_BUSY | 服务繁忙 |
| 100006 | DATA_INVALID | 数据格式错误 |
| 100007 | REQUEST_TOO_FREQUENT | 请求过于频繁 |
| 100008 | FILE_UPLOAD_FAILED | 文件上传失败 |
| 100009 | FILE_TYPE_NOT_ALLOWED | 文件类型不允许 |
| 100010 | FILE_SIZE_EXCEEDED | 文件大小超限 |
| 100101 | DB_QUERY_ERROR | 数据库查询错误 |
| 100102 | DB_INSERT_ERROR | 数据库插入错误 |
| 100103 | DB_UPDATE_ERROR | 数据库更新错误 |
| 100104 | DB_DELETE_ERROR | 数据库删除错误 |

### 认证授权错误 (11xxxx)

| 错误码 | 常量名 | 说明 |
|-------|-------|------|
| 110001 | INVALID_CREDENTIALS | 用户名或密码错误 |
| 110002 | ACCOUNT_DISABLED | 账号已禁用 |
| 110003 | ACCOUNT_LOCKED | 账号已锁定 |
| 110004 | ACCOUNT_NOT_FOUND | 账号不存在 |
| 110005 | PASSWORD_EXPIRED | 密码已过期 |
| 110006 | LOGIN_FAILED | 登录失败 |
| 110101 | TOKEN_INVALID | Token无效 |
| 110102 | TOKEN_EXPIRED | Token已过期 |
| 110103 | TOKEN_REFRESH_FAILED | Token刷新失败 |
| 110104 | TOKEN_NOT_PROVIDED | 未提供Token |
| 110105 | TOKEN_BLACKLISTED | Token已被加入黑名单 |
| 110201 | PERMISSION_DENIED | 无操作权限 |
| 110202 | ROLE_NOT_FOUND | 角色不存在 |
| 110203 | INSUFFICIENT_PRIVILEGES | 权限不足 |

## 使用方式

### 方式1: 使用错误码枚举抛出 (推荐)

```php
use App\Domain\Shared\Exceptions\BusinessException;
use App\Domain\Shared\Exceptions\ErrorCode\SystemErrorCode;

throw new BusinessException(SystemErrorCode::DATA_NOT_FOUND);
```

### 方式2: 使用枚举并自定义消息

```php
throw new BusinessException(SystemErrorCode::PARAM_INVALID, '用户名不能为空');
```

### 方式3: 直接使用错误码 (新模块开发时)

```php
// 视频模块错误示例
throw new BusinessException(200001, '视频文件格式不支持');
```

### 方式4: 附带额外数据

```php
throw new BusinessException(
    SystemErrorCode::PARAM_INVALID, 
    '参数错误', 
    ['field' => 'username', 'rule' => 'required']
);
```

### 方式5: 使用快捷方法

```php
throw BusinessException::notFound('用户不存在');
throw BusinessException::paramInvalid('邮箱格式错误');
throw BusinessException::forbidden('无权访问该资源');
```

### 方式6: 在控制器中使用

```php
// 直接抛出异常
$this->fail(SystemErrorCode::DATA_NOT_FOUND, '菜单不存在');

// 返回错误响应
return $this->error(SystemErrorCode::PARAM_INVALID, '参数错误');
```

## 新增错误码步骤

### 1. 在现有模块添加错误码

编辑对应的错误码枚举文件，如 `SystemErrorCode.php`:

```php
enum SystemErrorCode: int implements ErrorCodeInterface
{
    // ... 现有错误码
    
    // 新增错误码
    case NEW_ERROR = 100011;  // 新错误描述
    
    public function getMessage(): string
    {
        return match ($this) {
            // ... 现有消息
            self::NEW_ERROR => '新错误描述',
        };
    }
}
```

### 2. 新增业务模块错误码

在 `app/Domain/Shared/Exceptions/ErrorCode/` 目录下创建新的枚举文件：

```php
<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions\ErrorCode;

use App\Domain\Shared\Exceptions\ErrorCodeInterface;

/**
 * 视频模块错误码 (20xxxx)
 */
enum VideoErrorCode: int implements ErrorCodeInterface
{
    // ==================== 上传相关 (2000xx) ====================
    case UPLOAD_FAILED = 200001;
    case FORMAT_NOT_SUPPORTED = 200002;
    case SIZE_EXCEEDED = 200003;
    
    // ==================== 转码相关 (2001xx) ====================
    case TRANSCODE_FAILED = 200101;
    case TRANSCODE_TIMEOUT = 200102;

    public function getCode(): int
    {
        return $this->value;
    }

    public function getMessage(): string
    {
        return match ($this) {
            self::UPLOAD_FAILED => '视频上传失败',
            self::FORMAT_NOT_SUPPORTED => '视频格式不支持',
            self::SIZE_EXCEEDED => '视频文件过大',
            self::TRANSCODE_FAILED => '视频转码失败',
            self::TRANSCODE_TIMEOUT => '视频转码超时',
        };
    }
}
```

## 统一响应格式

### 成功响应

```json
{
    "code": 0,
    "message": "操作成功",
    "data": { ... }
}
```

### 错误响应

```json
{
    "code": 100001,
    "message": "参数校验失败",
    "data": null
}
```

### HTTP 状态码映射

| 业务错误码范围 | HTTP 状态码 | 说明 |
|--------------|-----------|------|
| 0 | 200 | 成功 |
| 1100xx | 401 | 认证失败 |
| 1102xx | 403 | 权限不足 |
| 100002 | 404 | 资源不存在 |
| 其他 | 400 | 业务错误 |

## 注意事项

1. **错误码唯一性**: 每个错误码必须全局唯一
2. **子模块规划**: 建议按功能分组规划子模块号，预留足够空间
3. **消息可读性**: 错误消息应当清晰明了，方便用户理解
4. **及时更新文档**: 新增错误码后，请及时更新本文档
