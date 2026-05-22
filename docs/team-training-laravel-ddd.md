# Laravel + DDD 分层架构培训

本文档用于团队内部培训，目标是让组员知道：为什么要这样分层、代码应该放在哪里、权限系统怎么运转、开发新模块时怎么落地。

## 培训目标

培训结束后，组员应该能做到：

- 看懂 `Modules/System/app` 的分层目录
- 判断一个类应该放到 Domain、Application、Infrastructure 还是 Interfaces
- 理解 `Ports/Outbound` 的作用
- 理解 Casbin 权限判断和权限扫描流程
- 按规范开发课程、题库、考试、订单、支付等后续模块
- 做代码评审时识别常见错层问题

## 建议培训安排

```text
第 1 部分：架构总览，15 分钟
第 2 部分：四层职责，25 分钟
第 3 部分：权限系统流程，20 分钟
第 4 部分：全局错误码和操作日志，20 分钟
第 5 部分：新功能开发演示，30 分钟
第 6 部分：练习和代码评审清单，20 分钟
```

总时长约 2 小时。

## 一句话理解当前架构

当前项目不是“纯理论 DDD”，而是：

```text
Laravel 框架能力 + 模块化业务边界 + DDD 分层目录 + 依赖倒置
```

Laravel 仍然负责：

- 路由
- Service Provider
- 容器绑定
- Request 验证
- Resource 输出
- Middleware
- Eloquent
- Artisan Command

DDD 负责：

- 业务模块边界
- 业务规则归属
- 依赖方向
- 外部能力抽象
- 可测试性

## 四层依赖方向

核心规则：

```mermaid
flowchart LR
    Interfaces["Interfaces\nController / Request / Resource / Middleware / Command"]
    Application["Application\nUse Case / Service / Port"]
    Domain["Domain\nEntity / ValueObject / Repository Interface"]
    Infrastructure["Infrastructure\nEloquent / JWT / Casbin / Hash / SDK"]

    Interfaces --> Application
    Application --> Domain
    Infrastructure --> Application
    Infrastructure --> Domain
```

允许：

```text
Controller 调 Application Service
Application Service 调 Domain Entity / Repository Interface / Port Interface
Infrastructure 实现 Application Port
Infrastructure 实现 Domain Repository Interface
Provider 绑定 Interface -> Implementation
```

禁止：

```text
Domain 调 Eloquent
Domain 调 Facade
Application 调 Eloquent Model
Application 调 JWTAuth
Application 调 CasbinManager
Controller 直接调 Repository
Repository 返回 JsonResponse
```

## 目录职责详解

### Domain

位置：

```text
Modules/{Module}/app/Domain
```

Domain 是业务核心，不关心 Laravel，不关心数据库，不关心 HTTP。

常见目录：

```text
Domain
  Contracts
  Entities
  Events
  Repositories
  ValueObjects
```

什么时候放 `Entities`：

- 有身份标识
- 有生命周期
- 有业务行为

例子：

```text
AdminUser
Role
Permission
Course
Order
Exam
```

什么时候放 `ValueObjects`：

- 没有身份
- 只关心值是否相等
- 需要封装校验或格式

例子：

```text
Email
Phone
Password
OrderNo
Money
CourseId
```

什么时候放 `Repositories`：

- 需要保存或查询领域实体
- 只定义接口，不写 Eloquent

例子：

```text
OrderRepositoryInterface
CourseRepositoryInterface
QuestionRepositoryInterface
```

什么时候放 `Contracts`：

- 领域对象需要某种外部能力
- 但领域层不应该依赖具体框架

当前例子：

```text
PasswordHasherInterface
```

### Application

位置：

```text
Modules/{Module}/app/Application
```

Application 是用例编排层。它负责“把事情串起来”，但不直接接触 HTTP 和具体基础设施。

常见目录：

```text
Application
  Commands
  DTOs
  Ports
    Outbound
  Queries
  Services
```

什么时候放 `Services`：

- 一个业务用例需要编排多个领域对象、仓储或端口
- Controller 需要调用它完成业务

例子：

```text
AuthService
AdminUserService
PermissionScanService
OrderService
PaymentService
ExamService
```

什么时候放 `Ports/Outbound`：

应用层需要调用外部能力时。

例子：

```text
TokenServiceInterface
PolicyEnforcerInterface
PaymentGatewayInterface
SmsSenderInterface
FileStorageInterface
AiGradingInterface
```

这些接口由外层实现：

```text
JwtTokenService
CasbinPolicyEnforcer
WechatPayGateway
AliyunSmsSender
S3FileStorage
OpenAiGradingService
```

什么时候放 `Commands`：

写操作输入对象。

例子：

```text
CreateCourseCommand
SubmitExamCommand
CreateOrderCommand
PayOrderCommand
```

什么时候放 `Queries`：

读操作输入对象。

例子：

```text
ListCoursesQuery
ListOrdersQuery
ExamResultQuery
```

什么时候放 `DTOs`：

应用层输出对象，尤其适合组合数据。

例子：

```text
OrderDetailDTO
CourseListItemDTO
ExamResultDTO
```

### Infrastructure

位置：

```text
Modules/{Module}/app/Infrastructure
```

Infrastructure 是技术实现层。所有可替换的技术细节都放这里。

当前例子：

```text
Infrastructure/Authentication/JwtTokenService.php
Infrastructure/Authorization/CasbinPolicyEnforcer.php
Infrastructure/Authorization/CasbinPolicySynchronizer.php
Infrastructure/Persistence/Eloquent/Models
Infrastructure/Persistence/Eloquent/Repositories
Infrastructure/Security/LaravelPasswordHasher.php
```

后续模块可能出现：

```text
Infrastructure/Payment/WechatPayGateway.php
Infrastructure/Payment/AlipayGateway.php
Infrastructure/Storage/LocalFileStorage.php
Infrastructure/Queue/RabbitMqPublisher.php
Infrastructure/Sms/AliyunSmsSender.php
```

### Interfaces

位置：

```text
Modules/{Module}/app/Interfaces
```

Interfaces 是外部入口和适配层。

常见目录：

```text
Interfaces
  Attributes
  Console
  Controllers
  Middleware
  Requests
  Resources
  Scanners
```

适合放：

- HTTP Controller
- Request 验证
- Resource 输出
- Middleware
- Artisan Command
- Attribute
- Scanner / Parser 这类输入适配器

注意：

```text
Controller 不直接调 Repository
Controller 不写复杂业务
Controller 只做 HTTP 输入输出转换
```

## 权限系统培训重点

### 权限判断流程

```mermaid
sequenceDiagram
    participant C as Client
    participant M as PermissionMiddleware
    participant A as AuthorizationService
    participant P as PolicyEnforcerInterface
    participant Cb as CasbinPolicyEnforcer
    participant DB as casbin_rules

    C->>M: 请求接口 + JWT
    M->>A: hasPathPermission(userId, path, method)
    A->>A: 根据 path/method 查 Permission
    alt 未找到权限配置
        A-->>M: false
        M-->>C: 403
    else 找到权限配置
    A->>P: enforcePermission(userId, permissionId)
    P->>Cb: 接口调用
    Cb->>DB: Casbin enforce
    DB-->>Cb: allow / deny
    Cb-->>M: true / false
    end
```

放进 `admin.permission` 的接口必须通过权限扫描生成权限数据；未配置权限默认拒绝，不再默认放行。

### Casbin 规则含义

普通角色：

```text
p, role_66, permission_269, *
g, user_70, role_66
```

意思：

```text
role_66 有 permission_269
user_70 拥有 role_66
所以 user_70 有 permission_269
```

超级管理员：

```text
p, role_1, *, *
g, user_1, role_1
```

意思：

```text
role_1 拥有所有权限
user_1 拥有 role_1
所以 user_1 拥有所有权限
```

### 权限扫描流程

```text
ScanPermissionsCommand
-> PermissionScanService
-> PermissionScannerInterface
-> ControllerPermissionScanner
-> Controller Attribute
-> permissions 表
```

为什么这样分：

- Command 只处理 CLI 输入输出
- Application Service 负责编排同步用例
- Scanner Interface 表示应用层需要“扫描权限”的能力
- ControllerPermissionScanner 负责具体扫描 Controller 注解

## 全局错误码和操作日志

这两个能力是跨业务域的基础设施。课程、题库、考试、订单、支付都会用，所以不能在各业务模块里随意定义返回码和日志结构。

### 错误码规则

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

核心要求：

```text
1. 不直接返回裸数字错误码
2. 错误码必须定义成枚举
3. 新增错误码枚举后必须注册到 ErrorCodeRegistry
4. 测试会校验错误码分段和重复值
```

### 新增错误码完整示例

假设现在课程模块要新增 3 个错误码：

```text
课程不存在
课程名称已存在
课程状态无效
```

因为课程业务域的错误码分段是：

```text
200000-209999  课程
```

所以课程错误码应该放在这个范围内。

#### 1. 新建错误码枚举

文件：

```text
src/Shared/Domain/Exceptions/ErrorCode/CourseErrorCode.php
```

代码：

```php
<?php

declare(strict_types=1);

namespace Shared\Domain\Exceptions\ErrorCode;

use Shared\Domain\Exceptions\ErrorCodeInterface;

/**
 * 课程错误码 (20xxxx)。
 */
enum CourseErrorCode: int implements ErrorCodeInterface
{
    case COURSE_NOT_FOUND = 200001;
    case COURSE_NAME_DUPLICATED = 200002;
    case COURSE_STATUS_INVALID = 200003;

    public function getCode(): int
    {
        return $this->value;
    }

    public function getMessage(): string
    {
        return match ($this) {
            self::COURSE_NOT_FOUND => '课程不存在',
            self::COURSE_NAME_DUPLICATED => '课程名称已存在',
            self::COURSE_STATUS_INVALID => '课程状态无效',
        };
    }
}
```

#### 2. 注册到全局错误码注册表

文件：

```text
src/Shared/Domain/Exceptions/ErrorCode/ErrorCodeRegistry.php
```

找到：

```php
public static function enumModules(): array
{
    return [
        SystemErrorCode::class => ErrorCodeModule::SYSTEM,
        AuthErrorCode::class => ErrorCodeModule::AUTH,
        AuditErrorCode::class => ErrorCodeModule::AUDIT,
    ];
}
```

改成：

```php
public static function enumModules(): array
{
    return [
        SystemErrorCode::class => ErrorCodeModule::SYSTEM,
        AuthErrorCode::class => ErrorCodeModule::AUTH,
        AuditErrorCode::class => ErrorCodeModule::AUDIT,
        CourseErrorCode::class => ErrorCodeModule::COURSE,
    ];
}
```

注册后，测试会自动校验：

```text
1. CourseErrorCode 是否实现 ErrorCodeInterface
2. 课程错误码是否落在 200000-209999 范围内
3. 是否和其他错误码重复
```

#### 3. 在应用服务中使用

Application Service 里不要返回 JSON，应该抛业务异常：

```php
use Shared\Domain\Exceptions\WarningException;
use Shared\Domain\Exceptions\ErrorCode\CourseErrorCode;

public function findDetail(int $courseId): Course
{
    $course = $this->courseRepository->findById($courseId);

    if ($course === null) {
        throw new WarningException(
            CourseErrorCode::COURSE_NOT_FOUND,
            httpStatusCode: 404
        );
    }

    return $course;
}
```

如果是创建课程时名称重复：

```php
if ($this->courseRepository->existsByName($name)) {
    throw new WarningException(CourseErrorCode::COURSE_NAME_DUPLICATED);
}
```

#### 4. 在 Controller 中使用

Controller 只负责 HTTP 输入输出转换。如果异常已经由全局异常处理接管，Controller 不需要 catch：

```php
use Shared\Domain\Exceptions\ErrorCode\CourseErrorCode;

public function show(int $id): JsonResponse
{
    $course = $this->courseService->findDetail($id);

    return $this->success(new CourseResource($course));
}
```

如果 Controller 里确实要直接返回错误响应，必须使用错误码枚举：

```php
return $this->error(
    CourseErrorCode::COURSE_STATUS_INVALID,
    httpStatus: 400
);
```

不要这样写：

```php
return response()->json(['code' => 200003, 'message' => '课程状态无效'], 400);
return $this->error(200003, '课程状态无效');
```

#### 5. 跑测试

新增错误码后至少跑：

```bash
docker exec -w "$DOCKER_WORKDIR" "$PHP_CONTAINER" ./vendor/bin/phpunit --testsuite Unit
```

如果错误码没有注册、跨错分段、和其他错误码重复，`ErrorCodeRegistryTest` 会失败。

### 操作日志规则

操作日志按业务域记录：

```text
system
course
question_bank
exam
order
payment
```

一次“用户 A 修改课程名称”的日志至少包含：

```text
business_domain = course
business_type   = course
business_id     = 课程ID
action          = update
operator_id     = 用户A
before_values   = 修改前字段
after_values    = 修改后字段
changed_values  = 字段差异
```

字段差异示例：

```json
{
  "name": {
    "before": "旧课程名",
    "after": "新课程名"
  }
}
```

详细规范见：

```text
docs/global-error-codes-and-operation-logs.md
```

Controller 不应该到处手写 `RecordOperationLogCommand`，也不应该给每个实体新增一个 `recordXxx()` 方法。正确做法是：

```text
Controller
-> Shared ResolvesRequestActorInfo
-> OperationLogService::recordSubjectChange()
-> 实体实现 OperationLogSubjectInterface
-> operation_logs 表
```

需要记录日志的实体实现：

```text
src/Shared/Domain/OperationLogs/OperationLogSubjectInterface.php
src/Shared/Interfaces/Controllers/Concerns/ResolvesRequestActorInfo.php
```

例如角色更新时，Controller 只传递前后实体和请求来源信息：

```php
$this->operationLogService->recordSubjectChange(
    OperationAction::UPDATE,
    $before,
    $role,
    $this->requestActorInfo($request)
);
```

实体字段快照、`business_type`、`target_type`、显示名称都由实体的 `operationLog...` 方法提供。后续课程、题库、订单、支付实体按同一个接口实现，不新增一堆 `recordCourse()`、`recordOrder()` 方法。

### 行为日志规则

行为日志记录用户操作轨迹，不记录字段前后差异：

```text
backend_login   登录后台
backend_logout  退出后台
api_access      访问接口
```

行为日志和操作日志的区别：

```text
操作日志：审计数据变更，如“管理员把角色名称从 A 改成 B”
行为日志：记录用户触发的系统动作，如“管理员请求了更新角色接口”
```

后端自动记录登录、退出，以及带权限注解的后台接口请求：

```text
POST /api/admin/login             backend_login
POST /api/admin/logout            backend_logout
PUT /api/admin/roles/{role}       system:role:update
```

行为日志由 `BehaviorLogMiddleware` 统一记录。后台模块不要手动拼 `jwt.auth`、`jwt.refresh`、`behavior.log`，统一使用后台中间件组。

```php
Route::prefix('admin')->group(function () {
    Route::middleware(['admin.auth'])->group(function () {
        // 只需要登录的后台接口
    });

    Route::middleware(['admin.permission'])->group(function () {
        // 需要权限验证的后台接口
    });
});
```

`admin.auth` 包含 `jwt.auth`、`jwt.refresh`、`behavior.log`；`admin.permission` 在此基础上再执行 `permission`。放进 `admin.permission` 的接口如果没有配置权限，默认拒绝访问。

`behavior_logs` 表重点字段：

```text
action_name   行为 ID，如 backend_login、backend_logout、system:role:update
action_label  行为名称
user_id       执行用户 ID
user_name     执行用户名称
path          请求路径
method        请求方法
status_code   响应状态码
request_id    请求 ID
data          少量补充数据，JSON 格式
ip            IP
user_agent    User-Agent
created_at    操作时间
```

设计原则：常用查询字段单独建列，`data` 只放少量补充信息，避免变成臃肿的万能字段。

系统行为日志没有前端上报接口。点击按钮后如果调用了后端接口，后端会按权限编码自动记录；如果只是纯前端展开、收起、切换 Tab，后端无法自动记录。

高频业务数据不要写入行为日志。例如 C 端课程学习进度、视频心跳、播放记录，应放入课程/学习域自己的业务表或事件中：

```text
learning_progress
learning_records
course_video_events
```

查询入口：

```text
GET /api/admin/behavior-logs
GET /api/admin/behavior-logs/{id}
```

审计日志清理统一走命令，不允许业务代码随意删除日志：

```bash
php artisan audit:logs:prune --days=180 --type=all
```

`--type` 支持 `all`、`operation`、`behavior`。生产环境按合规保留期配置定时任务，常见做法是每天凌晨清理超过保留期的数据。

## 开发新接口示例

以新增课程列表接口为例。

### 1. Domain

```text
Modules/Course/app/Domain/Entities/Course.php
Modules/Course/app/Domain/Repositories/CourseRepositoryInterface.php
```

### 2. Infrastructure

```text
Modules/Course/app/Infrastructure/Persistence/Eloquent/Models/CourseModel.php
Modules/Course/app/Infrastructure/Persistence/Eloquent/Repositories/CourseRepository.php
```

### 3. Application

简单查询可以先用 Service：

```text
Modules/Course/app/Application/Services/CourseService.php
```

如果查询条件变多，再加：

```text
Modules/Course/app/Application/Queries/ListCoursesQuery.php
Modules/Course/app/Application/DTOs/CourseListItemDTO.php
```

### 4. Interfaces

```text
Modules/Course/app/Interfaces/Controllers/CourseController.php
Modules/Course/app/Interfaces/Requests/ListCourseRequest.php
Modules/Course/app/Interfaces/Resources/CourseResource.php
```

Controller 示例：

```php
public function index(ListCourseRequest $request): JsonResponse
{
    $result = $this->courseService->paginate($request->validated());

    return $this->success(CourseResource::collection($result['data']));
}
```

## 常见错误

### 错误 1：Controller 直接查数据库

错误：

```php
CourseModel::query()->paginate();
```

正确：

```php
$this->courseService->paginate(...);
```

### 错误 2：Application Service 直接调第三方 SDK

错误：

```php
WechatPay::pay($order);
```

正确：

```php
$this->paymentGateway->pay($order);
```

接口放：

```text
Application/Ports/Outbound/PaymentGatewayInterface.php
```

实现放：

```text
Infrastructure/Payment/WechatPayGateway.php
```

### 错误 3：Domain 里使用 Laravel Facade

错误：

```php
Hash::make($password);
```

正确：

```php
$passwordHasher->make($password);
```

接口放：

```text
Domain/Contracts/PasswordHasherInterface.php
```

实现放：

```text
Infrastructure/Security/LaravelPasswordHasher.php
```

### 错误 4：所有东西都叫 Service

判断方式：

```text
业务用例编排       -> Application/Services
纯领域规则         -> Domain/Services
外部技术实现       -> Infrastructure/*
外部能力接口       -> Application/Ports/Outbound 或 Domain/Contracts
HTTP/CLI 入口      -> Interfaces/*
```

## 代码评审清单

评审每个 PR 时至少检查：

```text
1. Controller 是否只处理 HTTP 输入输出？
2. Controller 是否直接调用 Repository 或 Eloquent？
3. Application 是否直接引用 Infrastructure？
4. Domain 是否引用 Laravel、Eloquent、Facade、JWT、Casbin？
5. 外部能力是否通过 Port/Contract 抽象？
6. Repository 接口是否只表达持久化能力？
7. 权限接口是否有 Permission Attribute？
8. 新权限是否运行过 permission:scan？
9. Casbin 策略是否同步？
10. 单元测试是否覆盖核心服务？
```

## Git 提交门禁

项目通过 Git Hooks 做提交前校验：

```text
.githooks/pre-commit
.githooks/commit-msg
```

首次拉取项目后启用：

```bash
composer hooks:install
```

分支名规则：

```text
feat_course-management
dev_system-ddd
test_payment-flow
fix_permission-check
hotfix_login-token
```

注意：分支名不用 `feat:xxx` 或 `feat/xxx`，统一使用 `feat_xxx`。

Commit Message 规则：

```text
feat: 添加课程管理
fix: 修复权限判断
hotfix(auth): 修复 token 过期问题
dev：调整 DDD 目录
test: 补充支付单元测试
```

提交前会校验：

```text
1. 分支名
2. commit message
3. Laravel Pint 代码格式
4. Composer PSR-4 自动加载规范
```

如果本机 PHP 依赖都在 Docker 容器里，可以按自己的环境设置：

```bash
export PHP_CONTAINER=你的PHP容器名
export DOCKER_WORKDIR=容器内项目目录
```

不设置时，提交脚本会根据当前仓库路径和 Docker 挂载关系自动探测。

代码格式不通过时先修复：

```bash
docker exec -w "$DOCKER_WORKDIR" "$PHP_CONTAINER" ./vendor/bin/pint
```

## 练习题

### 练习 1：判断文件应该放哪里

把下面文件放到正确目录：

```text
WechatPayGateway.php
CreateOrderCommand.php
OrderRepositoryInterface.php
OrderModel.php
OrderController.php
OrderPaidEvent.php
ListOrdersQuery.php
OrderDetailDTO.php
PaymentGatewayInterface.php
```

参考答案：

```text
WechatPayGateway.php        -> Infrastructure/Payment
CreateOrderCommand.php      -> Application/Commands
OrderRepositoryInterface.php -> Domain/Repositories
OrderModel.php              -> Infrastructure/Persistence/Eloquent/Models
OrderController.php         -> Interfaces/Controllers
OrderPaidEvent.php          -> Domain/Events
ListOrdersQuery.php         -> Application/Queries
OrderDetailDTO.php          -> Application/DTOs
PaymentGatewayInterface.php -> Application/Ports/Outbound
```

### 练习 2：重构错层代码

错误代码：

```php
class OrderService
{
    public function pay(int $orderId): void
    {
        $order = OrderModel::find($orderId);
        WechatPay::pay($order->amount);
        DB::table('orders')->where('id', $orderId)->update(['status' => 'paid']);
    }
}
```

重构目标：

```text
OrderService 只编排用例
OrderRepositoryInterface 负责订单持久化接口
PaymentGatewayInterface 负责支付端口
WechatPayGateway 放 Infrastructure
OrderModel 放 Infrastructure/Persistence/Eloquent/Models
```

## 讲师提示

培训时不要一开始就讲术语。建议按这个顺序讲：

```text
1. 为什么以前会乱：Controller、Model、Service 全部混在一起
2. 现在怎么拆：入口、用例、业务规则、技术实现
3. 拿权限系统举例，从请求一路走到 Casbin
4. 让组员现场判断几个文件应该放哪里
5. 最后用代码评审清单做收尾
```

DDD 的目标不是目录漂亮，而是让系统在课程、题库、考试、订单、支付越来越多以后，仍然能看懂、能测试、能替换实现。
