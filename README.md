# 在线 100 分后台服务

基于 Laravel 11、PHP 8.4、模块化和 DDD 分层的后台服务。当前已完成系统管理模块的认证、菜单、角色、权限、Casbin RBAC 权限判断和基础数据同步。

## 技术栈

- **框架**: Laravel 11.x
- **PHP**: 8.4+
- **模块化**: nwidart/laravel-modules
- **数据库**: MySQL 8.0+
- **认证**: JWT, tymon/jwt-auth
- **权限**: Casbin RBAC
- **架构**: Laravel + 模块化 + DDD 分层
- **测试**: PHPUnit, 测试库 `zaixian100f_test`

## 架构原则

本项目采用“Laravel + DDD 分层目录”，不是脱离 Laravel 的纯 DDD。Laravel 负责路由、容器、Provider、Request、Resource、Middleware、Eloquent 等框架能力；业务代码按模块放在 `Modules/*` 下。

依赖方向必须保持：

```text
Interfaces -> Application -> Domain
Infrastructure -> Application/Domain 的接口
Providers 负责绑定接口和实现
```

禁止方向：

```text
Domain -> Infrastructure
Application -> Infrastructure
Domain/Application -> HTTP Request、JsonResponse、JWTAuth、Eloquent Model、Facade
Interfaces -> Repository, 运行时代码应通过 Application Service
```

## 当前模块结构

以 `Modules/System/app` 为例：

```text
Modules/System/app
├── Application
│   ├── Commands
│   │   ├── Concerns
│   │   │   └── ParsesNullableFields.php
│   │   ├── CreateAdminUserCommand.php
│   │   └── ...
│   ├── DTOs
│   ├── Ports
│   │   └── Outbound
│   │       ├── PermissionScannerInterface.php
│   │       ├── PolicyEnforcerInterface.php
│   │       ├── PolicySynchronizerInterface.php
│   │       └── TokenServiceInterface.php
│   ├── Queries
│   └── Services
│       ├── AdminUserService.php
│       ├── AuthService.php
│       ├── AuthorizationService.php
│       ├── MenuService.php
│       ├── PermissionScanService.php
│       ├── PermissionService.php
│       └── RoleService.php
├── Domain
│   ├── Contracts
│   │   └── PasswordHasherInterface.php
│   ├── Entities
│   │   ├── Concerns
│   │   │   ├── AssertsNotBlank.php
│   │   │   ├── HasIdentity.php
│   │   │   ├── HasStatusToggle.php
│   │   │   └── SystemOperationLogSubject.php
│   │   ├── AdminUser.php
│   │   └── ...
│   ├── Events
│   ├── Repositories
│   └── ValueObjects
│       ├── UserId.php
│       ├── RoleId.php
│       └── ...
├── Infrastructure
│   ├── Authentication
│   │   └── JwtTokenService.php
│   ├── Authorization
│   │   ├── CasbinManager.php
│   │   ├── CasbinPolicyEnforcer.php
│   │   ├── CasbinPolicySynchronizer.php
│   │   └── DatabaseAdapter.php
│   ├── Persistence
│   │   └── Eloquent
│   │       ├── Models
│   │       └── Repositories
│   └── Security
│       └── LaravelPasswordHasher.php
├── Interfaces
│   ├── Attributes
│   ├── Console
│   │   └── Commands
│   ├── Controllers
│   ├── Middleware
│   ├── Requests
│   ├── Resources
│   └── Scanners
└── Providers
```

## 各层职责

### Domain

领域层只表达业务模型和业务规则。

适合放：

- `Entities`: 实体，如 `AdminUser`、`Role`
- `ValueObjects`: 值对象，如 `Email`、`Password`
- `Repositories`: 仓储接口，只描述聚合/实体的持久化能力
- `Contracts`: 领域对象需要的外部能力接口，如 `PasswordHasherInterface`
- `Events`: 领域事件

不要放：

- Eloquent Model
- Laravel Facade
- HTTP Request / Response
- JWT / Casbin 具体实现

### Application

应用层负责编排用例，不处理 HTTP，也不关心具体技术实现。

适合放：

- `Services`: 应用服务，用来编排实体、仓储和端口
- `Commands`: 写操作输入对象
- `Queries`: 读操作输入对象
- `DTOs`: 应用层输出对象
- `Ports/Outbound`: 应用层要调用的外部能力接口

`Ports/Outbound` 是应用层向外部世界发起调用的端口。例如：

```text
TokenServiceInterface        -> Infrastructure/Authentication/JwtTokenService
PolicyEnforcerInterface      -> Infrastructure/Authorization/CasbinPolicyEnforcer
PolicySynchronizerInterface  -> Infrastructure/Authorization/CasbinPolicySynchronizer
PermissionScannerInterface   -> Interfaces/Scanners/ControllerPermissionScanner
```

### Infrastructure

基础设施层负责具体技术实现。

适合放：

- Eloquent Models
- Eloquent Repositories
- Casbin 实现
- JWT 实现
- Laravel Hash 实现
- Redis、MQ、第三方支付、文件存储、短信、邮件等 SDK 封装

### Interfaces

接口层负责外部入口和适配。

适合放：

- HTTP Controllers
- Form Requests
- API Resources
- Middleware
- Artisan Commands
- Attributes
- Scanner / Parser 这类输入适配器

Controller 不应直接调用 Repository。Controller 应该调用 Application Service。

## 权限系统

运行时权限判断通过 Casbin 完成，不通过数据库数组直接判断。

流程：

```text
HTTP 请求
-> PermissionMiddleware
-> JWT 解析用户
-> AuthorizationService 根据 path/method 找 permission
-> PolicyEnforcerInterface
-> CasbinPolicyEnforcer
-> Casbin enforce(user_x, permission_x, *)
```

Casbin 策略表：

```text
p, role_66, permission_269, *
g, user_70, role_66
```

含义：

```text
role_66 拥有 permission_269
user_70 拥有 role_66
所以 user_70 拥有 permission_269
```

超级管理员角色可以使用通配策略：

```text
p, role_x, *, *
```

## 全局错误码

接口错误码由全局枚举统一管理，禁止业务代码随意返回裸数字错误码。

错误码分段：

```text
100000-109999  系统通用
110000-119999  认证授权
120000-129999  审计日志
200000-209999  课程
210000-219999  题库
220000-229999  考试
230000-239999  订单
240000-249999  支付
```

核心入口：

```text
src/Shared/Domain/Exceptions/ErrorCode/ErrorCodeRegistry.php
```

使用方式：

```php
return $this->error(SystemErrorCode::DATA_NOT_FOUND, '用户不存在');
throw new WarningException(AuthErrorCode::PERMISSION_DENIED);
```

## 操作日志

跨业务操作日志放在 `src/Shared`，通过 `operation_logs` 表统一记录。

操作日志由 Application Service 通过 `RecordsOperationLog` trait 记录，Controller 不直接调用 `OperationLogService`。流程：

```text
Controller -> 传递 RequestActorInfo 给 Service
Service (RecordsOperationLog trait) -> recordOperationLog()
-> OperationLogService::recordSubjectChange()
-> 实体实现 OperationLogSubjectInterface
-> operation_logs 表
```

共享 trait：

```text
src/Shared/Application/Services/Concerns/RecordsOperationLog.php
```

支持按业务域查询：

```text
system          系统管理
course          课程
question_bank   题库
exam            考试
order           订单
payment         支付
```

日志会记录：

```text
business_domain  业务域
business_type    业务类型
business_id      业务ID
action           create/update/delete/assign/sync
operator_id      操作人ID
operator_name    操作人名称
before_values    操作前数据
after_values     操作后数据
changed_values   字段变更明细
```

## 行为日志

行为日志也放在 `src/Shared`，通过 `behavior_logs` 表记录后台用户的系统行为。

它和操作日志的区别：

```text
操作日志：用户修改了什么数据，如更新角色、删除用户
行为日志：用户触发了什么系统动作，如登录后台、退出后台、请求某个后台接口
```

后端会自动记录后台登录、退出，以及带权限注解的后台接口请求。纯前端点击如果没有请求后端，后端无法感知，不在系统行为日志范围内。

```text
action_name   行为ID，如 backend_login、backend_logout、system:role:update
action_label  行为名称
user_id       执行用户ID
user_name     执行用户名称
path          请求路径
method        请求方法
status_code   响应状态码
request_id    请求ID
data          少量补充数据，JSON格式
ip            IP
user_agent    User-Agent
created_at    操作时间
```

后台查询入口：

```text
GET /api/admin/behavior-logs
GET /api/admin/behavior-logs/{id}
```

后台查询接口：

```text
GET /api/admin/operation-logs
GET /api/admin/operation-logs/{id}
```

审计日志保留期通过命令统一清理：

```bash
php artisan audit:logs:prune --days=180 --type=all
```

`--type` 支持 `all`、`operation`、`behavior`。建议生产环境按业务合规要求配置定时任务，例如每天凌晨清理 180 天以前的日志。

## 权限注解和扫描

接口权限通过 Attribute 标注：

```php
use Shared\Interfaces\Attributes\Permission;

#[Permission(code: 'system:user:list', name: '用户列表', menuCode: 'system:user')]
public function index(): JsonResponse
{
    // ...
}
```

扫描权限：

```bash
php artisan permission:scan
```

后台路由统一使用中间件组：

```php
Route::middleware(['admin.auth'])->group(function () {
    // 只需要登录的后台接口
});

Route::middleware(['admin.permission'])->group(function () {
    // 需要权限验证的后台接口
});
```

`admin.auth` 包含 `jwt.auth`、`jwt.refresh`、`behavior.log`；`admin.permission` 在此基础上再执行 `permission`。放进 `admin.permission` 的接口如果没有配置权限，默认拒绝访问。

扫描逻辑分层：

```text
Interfaces/Console/Commands/ScanPermissionsCommand.php
-> Application/Services/PermissionScanService.php
-> Application/Ports/Outbound/PermissionScannerInterface.php
-> Interfaces/Scanners/ControllerPermissionScanner.php
```

## 新模块开发流程

创建 DDD 模块：

```bash
php artisan module:make-ddd Course
```

推荐开发顺序：

1. 定义领域实体和值对象: `Domain/Entities`, `Domain/ValueObjects`
2. 定义仓储接口: `Domain/Repositories`
3. 实现 Eloquent Model 和 Repository: `Infrastructure/Persistence/Eloquent`
4. 如果需要外部能力，先定义端口: `Application/Ports/Outbound`
5. 编写应用服务: `Application/Services`
6. 编写 Controller、Request、Resource: `Interfaces`
7. 注册路由和服务绑定
8. 补充测试

新增模块如果需要权限注解，统一引用：

```php
use Shared\Interfaces\Attributes\Permission;
```

## 什么时候使用 Commands、Queries、DTOs

当前目录已预留：

```text
Application/Commands
Application/Queries
Application/DTOs
```

使用建议：

- `Commands`: 写操作输入对象，如 `CreateCourseCommand`
- `Queries`: 查询输入对象，如 `ListOrdersQuery`
- `DTOs`: 应用层输出对象，如 `OrderDetailDTO`

当 Service 方法开始出现大量 `array $data`、`array $filters`，或者返回结构不是单个实体时，就应该逐步引入这些对象。

## 基础数据

同步基础数据：

```bash
php artisan db:seed --class=Modules\\System\\Database\\Seeders\\SystemDatabaseSeeder --force
```

该 Seeder 会：

- 创建系统菜单
- 创建基础权限
- 创建角色
- 创建管理员用户
- 扫描权限注解
- 同步角色权限
- 同步 Casbin `p/g` 策略

开发环境默认账号：

```text
admin / admin123
test_role_user / password123
```

仅用于本地开发和测试环境。

## 测试

PHPUnit 已隔离到测试库：

```text
zaixian100f_test
```

避免测试清空开发库 `zaixian100f_new`。

运行测试：

```bash
# 单元测试
./vendor/bin/phpunit --testsuite Unit

# 全量测试
./vendor/bin/phpunit
```

Docker 容器内运行：

```bash
# 如果自动探测失败，按你的本机环境设置：
export PHP_CONTAINER=你的PHP容器名
export DOCKER_WORKDIR=容器内项目目录

docker exec -w "$DOCKER_WORKDIR" "$PHP_CONTAINER" ./vendor/bin/phpunit
```

## Git 提交规范

项目已提供 Git Hooks：

```text
.githooks/pre-commit
.githooks/commit-msg
```

当前仓库已启用：

```bash
git config core.hooksPath .githooks
```

其他成员首次拉取后可执行：

```bash
composer hooks:install
```

### 分支名规范

分支类型和描述之间统一使用下划线 `_` 分隔。

允许：

```text
feat_course-management
dev_system-ddd
test_payment-flow
fix_permission-check
hotfix_login-token
```

当前分支不符合规范时，提交会被阻止。

### Commit Message 规范

提交信息使用冒号：

```text
feat: 添加课程管理
fix: 修复权限判断
hotfix(auth): 修复 token 过期问题
dev：调整 DDD 目录
test: 补充支付单元测试
```

允许的类型：

```text
feat, dev, test, fix, hotfix
```

### 提交前校验

`pre-commit` 会执行：

```text
1. 分支名校验
2. Laravel Pint 代码格式校验
3. Composer PSR-4 自动加载规范校验
```

手动执行：

```bash
scripts/git-hooks/check-code-style.sh
```

Hook 会优先使用本机环境变量：

```bash
export PHP_CONTAINER=你的PHP容器名
export DOCKER_WORKDIR=容器内项目目录
```

如果没有设置，脚本会根据当前 Git 仓库路径和 Docker 容器挂载关系自动探测 PHP 容器及容器内项目目录；探测不到时才回退到本机执行。

自动修复代码格式：

```bash
docker exec -w "$DOCKER_WORKDIR" "$PHP_CONTAINER" ./vendor/bin/pint
```

## Docker 常用命令

```bash
docker exec -w "$DOCKER_WORKDIR" "$PHP_CONTAINER" composer install
docker exec -w "$DOCKER_WORKDIR" "$PHP_CONTAINER" php artisan migrate
docker exec -w "$DOCKER_WORKDIR" "$PHP_CONTAINER" php artisan db:seed
docker exec -w "$DOCKER_WORKDIR" "$PHP_CONTAINER" php artisan permission:scan
```

## 代码放置速查

```text
业务规则                         -> Domain/Entities 或 Domain/ValueObjects
实体共享行为（trait）             -> Domain/Entities/Concerns
ID 值对象公共接口                 -> src/Shared/Domain/ValueObjects/DomainIdInterface
持久化接口                       -> Domain/Repositories
领域需要的外部能力接口           -> Domain/Contracts
应用用例编排                     -> Application/Services
应用调用外部系统的端口           -> Application/Ports/Outbound
查询条件                         -> Application/Queries
写操作输入                       -> Application/Commands
Command 共享辅助（trait）         -> Application/Commands/Concerns
应用输出结构                     -> Application/DTOs
操作日志记录（trait）             -> src/Shared/Application/Services/Concerns/RecordsOperationLog
Eloquent Model                   -> Infrastructure/Persistence/Eloquent/Models
Repository 实现                  -> Infrastructure/Persistence/Eloquent/Repositories
JWT、Casbin、Hash、支付、短信等实现 -> Infrastructure/*
Controller、Request、Resource    -> Interfaces/*
Artisan Command                  -> Interfaces/Console/Commands
```

## 培训文档

团队培训材料见：

```text
docs/team-training-laravel-ddd.md
docs/global-error-codes-and-operation-logs.md
```
