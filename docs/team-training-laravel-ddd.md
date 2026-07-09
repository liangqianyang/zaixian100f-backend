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
第 6 部分：API 接口文档规范，15 分钟
第 7 部分：练习和代码评审清单，20 分钟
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
    Concerns         <- 实体共享 trait（HasIdentity、HasStatusToggle 等）
  Events
  Repositories
  ValueObjects
```

ID 值对象公共接口位于共享层：`src/Shared/Domain/ValueObjects/DomainIdInterface.php`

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
    Concerns         <- Command 共享辅助 trait（ParsesNullableFields）
  DTOs
  Ports
    Outbound
  Queries
  Services
```

`src/Shared/Application/Services/Concerns/` 下放跨模块共享的 Service trait（如 `RecordsOperationLog`）。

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

> **为什么叫 Port / Outbound**：来自"端口与适配器（六边形）架构"。**Port = 端口**，像插座——应用只认插座形状，不问插头谁造；**Outbound = 出站**，方向是"应用 → 外部"（调 JWT、Casbin、运行环境、OSS…）。它实现的是**依赖倒置**：应用想用框架能力但不能直接依赖（分层禁令），于是定义端口，由 Infrastructure 实现并注入。与之相对的"入站（外部 → 应用）"在本项目由 Controller / Artisan 直接承担，暂未单建 Inbound 接口。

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

> ⚠️ **别和 Artisan Command 混淆**：项目里有两个都叫 "Command" 的目录，是两种完全不同的东西，只是同名。

| 目录 | 是什么 | 形态 | 触发方式 |
|---|---|---|---|
| `Interfaces/Console/Commands/` | Artisan 终端命令 | 继承 `Illuminate\Console\Command`，有 `$signature` / `$description` / `handle()` | 终端敲 `php artisan permission:scan` |
| `Application/Commands/` | 写操作的入参对象 | 普通 `readonly class`，只装数据，带 `fromArray()` | Controller 把 Request 转成它，喂给 Service |

对比代码：

```php
// Interfaces/Console/Commands/ScanPermissionsCommand.php —— 终端命令
class ScanPermissionsCommand extends Command
{
    protected $signature = 'permission:scan {--path=}';   // ← 这是一条 CLI 指令
    public function handle(): int { /* ... */ }           // ← 终端敲一次执行一次
}

// Application/Commands/CreateCourseCommand.php —— 写操作入参
readonly class CreateCourseCommand                        // ← 不继承任何东西，只装数据
{
    public function __construct(public string $name, /* ... */) {}
    public static function fromArray(array $data): self { /* ... */ }
}
```

**为什么同名**：词源不同。Console Command 是 Laravel/Artisan 的"命令行指令"，Application Command 是 CQRS / 命令模式里"改变系统状态的意图"。这是社区标准惯例，不要改名。

两者靠命名空间和命名动词天然隔开，实际不会混：

- 终端命令用**动作动词**：`Scan` / `Make` / `Prune` → `ScanPermissionsCommand`、`MakeDddModuleCommand`
- 入参对象用 **CRUD 动词**：`Create` / `Update` → `CreateCourseCommand`、`UpdateRoleCommand`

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

> **关于 `Concerns/` 目录**：任何叫 `Concerns/` 的目录里都是 **trait**（没有别的）。命名沿袭 Laravel 惯例（如 `Illuminate\Database\Eloquent\Concerns`），"concern"即横向关注点。trait 跟着服务对象分目录，不堆在一起：服务实体的放 `Domain/Entities/Concerns`（`HasIdentity`、`HasStatusToggle`），服务 Command 的放 `Application/Commands/Concerns`（`ParsesNullableFields`），服务 Controller 的放 `Interfaces/Controllers/Concerns`（`ResolvesRequestActorInfo`），跨模块 Service 的放 `src/Shared/Application/Services/Concerns`（`RecordsOperationLog`）。它是**水平组合**，不是父子继承。

> **响应数据流转：Entity / DTO / Resource**：三者是响应链路的三个工位，不是竞争关系。**Entity**（Domain，领域实体）→ **DTO**（Application，数据传输对象，组合多对象 / 跨层搬运，不懂 HTTP）→ **Resource**（Interfaces，继承 `JsonResource`，响应格式化 + 脱敏，强依赖 HTTP）。Service 多数直接返回 Entity，Controller 再 `new XxxResource($entity)` 包一层输出；只有需要组合多个对象或跨层传递时才上 DTO（如 `LoginResult` = token + 用户）。详见 README「Entity / DTO / Resource：响应数据怎么流转」。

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
use Shared\Domain\Exceptions\BusinessException;

public function findDetail(int $courseId): Course
{
    $course = $this->courseRepository->findById($courseId);

    if ($course === null) {
        // 数据不存在走 BusinessException::notFound（校验类，默认不记日志）
        throw BusinessException::notFound('课程不存在');
    }

    return $course;
}
```

如果是创建课程时名称重复：

```php
if ($this->courseRepository->existsByName($name)) {
    throw BusinessException::alreadyExists('课程名称已存在');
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

Controller 不应该到处手写 `RecordOperationLogCommand`，也不应该给每个实体新增一个 `recordXxx()` 方法。操作日志由 Application Service 通过 `RecordsOperationLog` trait 记录，Controller 只负责传递操作人信息。

```text
Controller
-> ResolvesRequestActorInfo 获取 requestActorInfo
-> 传递给 Application Service 方法参数

Application Service (RecordsOperationLog trait)
-> recordOperationLog()
-> OperationLogService::recordSubjectChange()
-> 实体实现 OperationLogSubjectInterface
-> operation_logs 表
```

核心文件：

```text
src/Shared/Application/Services/Concerns/RecordsOperationLog.php
src/Shared/Domain/OperationLogs/OperationLogSubjectInterface.php
src/Shared/Interfaces/Controllers/Concerns/ResolvesRequestActorInfo.php
```

`RecordsOperationLog` trait 要求使用方实现 `getOperationLogService(): OperationLogService` 方法，避免魔术属性访问。

例如角色更新时，Controller 只传递操作人信息：

```php
// Controller
$role = $this->roleService->update(
    $id,
    UpdateRoleCommand::fromArray($request->validated()),
    $this->requestActorInfo($request)
);
```

Service 内部通过 trait 记录日志：

```php
// RoleService（使用 RecordsOperationLog trait）
$this->recordOperationLog(OperationAction::UPDATE, $before, $role, $requestInfo);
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

以新增课程管理为例，完整演示从 Entity 到 Controller 的 CRUD 全链路。可参考现有 `Modules/System` 中的 `Role` 模块。

### 1. Domain — 值对象

每个实体需要自己的 ID 值对象，实现 `DomainIdInterface`：

```text
Modules/Course/app/Domain/ValueObjects/CourseId.php
```

```php
<?php

declare(strict_types=1);

namespace Modules\Course\Domain\ValueObjects;

final readonly class CourseId implements DomainIdInterface
{
    public function __construct(
        private int $value
    ) {
        if ($value <= 0) {
            throw new \InvalidArgumentException('课程ID必须大于0');
        }
    }

    public function getValue(): int
    {
        return $this->value;
    }

    public function equals(CourseId $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }
}
```

其他值对象（如 `Money`、`CourseStatus`）按需创建，放在 `Domain/ValueObjects/` 下。

### 2. Domain — 实体

实体通过 trait 组合共享行为，需要：

- `ENTITY_LABEL` 常量：供 `HasIdentity` trait 生成可读的错误消息
- `use` 四个 Concerns trait
- 实现 `OperationLogSubjectInterface` 的剩余方法（`operationLogBusinessType` 等）

```text
Modules/Course/app/Domain/Entities/Course.php
```

```php
<?php

declare(strict_types=1);

namespace Modules\Course\Domain\Entities;

use DateTimeImmutable;
use Modules\Course\Domain\ValueObjects\CourseId;
use Modules\System\Domain\Entities\Concerns\AssertsNotBlank;
use Modules\System\Domain\Entities\Concerns\HasIdentity;
use Modules\System\Domain\Entities\Concerns\HasStatusToggle;
use Shared\Domain\OperationLogs\BusinessDomain;
use Shared\Domain\OperationLogs\OperationLogSubjectInterface;

class Course implements OperationLogSubjectInterface
{
    use AssertsNotBlank;
    use HasIdentity;
    use HasStatusToggle;

    // HasIdentity::setId() 抛异常时用这个 label
    protected const string ENTITY_LABEL = '课程';

    private ?CourseId $id = null;
    private string $name;
    private int $price;
    private ?DateTimeImmutable $createdAt = null;
    private ?DateTimeImmutable $updatedAt = null;

    public function __construct(string $name, int $price = 0)
    {
        self::assertNotBlank($name, '课程名称');
        $this->name = $name;
        $this->price = $price;
        $this->status = Status::enabled();
    }

    public function getId(): ?CourseId { return $this->id; }
    // getName, setName, getPrice, setPrice ...
    // getCreatedAt, setCreatedAt, getUpdatedAt, setUpdatedAt ...

    // OperationLogSubjectInterface — 业务域
    public function operationLogBusinessDomain(): BusinessDomain
    {
        return BusinessDomain::COURSE; // 需要在枚举中新增
    }

    // OperationLogSubjectInterface — 实体特有的方法
    public function operationLogBusinessType(): string { return 'course'; }
    public function operationLogTargetType(): string { return 'course'; }
    public function operationLogTargetLabel(): string { return '课程'; }
    public function operationLogTargetName(): string { return $this->name; }
    public function operationLogValues(): array
    {
        return [
            'name' => $this->name,
            'price' => $this->price,
            'status' => $this->status->getValue(),
        ];
    }
}
```

trait 说明：

```text
HasIdentity            — setId() 带不可变守卫，依赖 DomainIdInterface
HasStatusToggle        — enable()、disable()、applyStatus(int)、isEnabled()
AssertsNotBlank        — assertNotBlank(string $value, string $field)
SystemOperationLogSubject — operationLogBusinessDomain() 返回 SYSTEM、operationLogTargetId()
```

注意：`SystemOperationLogSubject` 只适用于 System 模块的实体。课程模块需要自己实现 `operationLogBusinessDomain()` 返回 `BusinessDomain::COURSE`，但 `operationLogTargetId()` 的逻辑相同，可以创建一个 `CourseOperationLogSubject` trait 或直接在实体中实现。

### 3. Domain — 仓储接口

只声明持久化能力，不写 Eloquent：

```text
Modules/Course/app/Domain/Repositories/CourseRepositoryInterface.php
```

```php
interface CourseRepositoryInterface
{
    public function findById(int $id): ?Course;
    public function save(Course $course): Course;
    public function delete(int $id): bool;
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array;
}
```

### 4. Infrastructure — Model 和 Repository

Eloquent Model 只做数据库映射，不包含业务逻辑：

```text
Modules/Course/app/Infrastructure/Persistence/Eloquent/Models/CourseModel.php
```

Repository 实现 `CourseRepositoryInterface`，负责 Model ↔ Entity 转换：

```text
Modules/Course/app/Infrastructure/Persistence/Eloquent/Repositories/CourseRepository.php
```

Repository 的 `save()` 用 `whereKey($id)->update($data)` 代替 `find() + update()`，避免重复查询。`toEntity()` 方法负责把 Model 转成领域实体，包括调用 `$entity->setId(new CourseId($model->id))`。

### 5. Application — Command

**Create Command**：所有必填字段直接声明类型，`fromArray()` 做类型转换。

```text
Modules/Course/app/Application/Commands/CreateCourseCommand.php
```

```php
readonly class CreateCourseCommand
{
    public function __construct(
        public string $name,
        public int $price = 0,
        public int $status = Status::ENABLED,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) $data['name'],
            price: (int) ($data['price'] ?? 0),
            status: (int) ($data['status'] ?? Status::ENABLED),
        );
    }
}
```

**Update Command**：每个可更新字段配一个 `has*` 布尔标记，用 `ParsesNullableFields` trait。

```text
Modules/Course/app/Application/Commands/UpdateCourseCommand.php
```

```php
use Modules\System\Application\Commands\Concerns\ParsesNullableFields;

readonly class UpdateCourseCommand
{
    use ParsesNullableFields;

    public function __construct(
        public ?string $name = null,
        public bool $hasName = false,
        public ?int $price = null,
        public bool $hasPrice = false,
        public ?int $status = null,
        public bool $hasStatus = false,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: self::nullableString($data, 'name'),
            hasName: array_key_exists('name', $data),
            price: self::nullableInt($data, 'price'),
            hasPrice: array_key_exists('price', $data),
            status: self::nullableInt($data, 'status'),
            hasStatus: array_key_exists('status', $data),
        );
    }
}
```

`has*` 标记的作用：区分"客户端没有发送这个字段"和"客户端发送了 null"。`ParsesNullableFields` 提供 `nullableString()`、`nullableInt()`、`nullableBool()` 三个辅助方法，统一处理 null 语义。

### 6. Application — Service

Service 使用 `RecordsOperationLog` trait 记录操作日志，写方法必须：

- 接受 `?RequestActorInfo $requestInfo = null` 作为最后一个参数
- 用 `$this->transactionManager->run(...)` 包裹写操作
- update 时用 `clone $before` 创建可修改副本，保留原实体作为日志快照
- 实现 `getOperationLogService()` 返回注入的实例

```text
Modules/Course/app/Application/Services/CourseService.php
```

```php
readonly class CourseService
{
    use RecordsOperationLog;

    public function __construct(
        private CourseRepositoryInterface $courseRepository,
        private TransactionManagerInterface $transactionManager,
        private OperationLogService $operationLogService,
    ) {}

    public function create(CreateCourseCommand $command, ?RequestActorInfo $requestInfo = null): Course
    {
        return $this->transactionManager->run(function () use ($command, $requestInfo): Course {
            $course = new Course($command->name, $command->price);
            $course = $this->courseRepository->save($course);

            $this->recordOperationLog(OperationAction::CREATE, null, $course, $requestInfo);

            return $course;
        });
    }

    public function update(int $id, UpdateCourseCommand $command, ?RequestActorInfo $requestInfo = null): Course
    {
        return $this->transactionManager->run(function () use ($id, $command, $requestInfo): Course {
            $before = $this->courseRepository->findById($id);
            if ($before === null) {
                throw BusinessException::notFound('课程不存在');
            }

            // clone 保留 before 快照，修改副本
            $course = clone $before;

            if ($command->hasName) {
                $course->setName($command->name ?? '');
            }
            if ($command->hasPrice && $command->price !== null) {
                $course->setPrice($command->price);
            }
            if ($command->hasStatus && $command->status !== null) {
                $course->applyStatus($command->status);
            }

            $course = $this->courseRepository->save($course);
            $this->recordOperationLog(OperationAction::UPDATE, $before, $course, $requestInfo);

            return $course;
        });
    }

    public function delete(int $id, ?RequestActorInfo $requestInfo = null): bool
    {
        return $this->transactionManager->run(function () use ($id, $requestInfo): bool {
            $before = $this->courseRepository->findById($id);
            if ($before === null) {
                throw BusinessException::notFound('课程不存在');
            }

            $deleted = $this->courseRepository->delete($id);
            if ($deleted) {
                $this->recordOperationLog(OperationAction::DELETE, $before, null, $requestInfo);
            }

            return $deleted;
        });
    }

    public function findById(int $id): ?Course
    {
        return $this->courseRepository->findById($id);
    }

    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        return $this->courseRepository->paginate($filters, $page, $perPage);
    }

    protected function getOperationLogService(): OperationLogService
    {
        return $this->operationLogService;
    }
}
```

### 7. Interfaces — Controller

Controller 只做 HTTP 输入输出转换，不直接操作 Repository 或 `OperationLogService`。

```text
Modules/Course/app/Interfaces/Controllers/CourseController.php
```

```php
class CourseController extends BaseController
{
    use ResolvesRequestActorInfo;

    public function __construct(
        private readonly CourseService $courseService
    ) {}

    #[Permission(code: 'course:list', name: '课程列表', menuCode: 'course')]
    public function index(Request $request): JsonResponse
    {
        $result = $this->courseService->paginate($request->only(['name', 'status']),
            (int) $request->input('page', 1), (int) $request->input('per_page', 15));

        $data = array_map(fn ($c) => new CourseResource($c), $result['data']);

        return $this->paginate($data, $result['total'],
            (int) $request->input('page', 1), (int) $request->input('per_page', 15));
    }

    #[Permission(code: 'course:show', name: '课程详情', menuCode: 'course')]
    public function show(Request $request, int $id): JsonResponse
    {
        $course = $this->courseService->findById($id);
        if ($course === null) {
            return $this->error(CourseErrorCode::COURSE_NOT_FOUND, httpStatus: 404);
        }

        return $this->success(new CourseResource($course));
    }

    #[Permission(code: 'course:create', name: '创建课程', menuCode: 'course')]
    public function store(StoreCourseRequest $request): JsonResponse
    {
        $course = $this->courseService->create(
            CreateCourseCommand::fromArray($request->validated()),
            $this->requestActorInfo($request)
        );

        return $this->success(new CourseResource($course), '创建成功');
    }

    #[Permission(code: 'course:update', name: '更新课程', menuCode: 'course')]
    public function update(UpdateCourseRequest $request, int $id): JsonResponse
    {
        $course = $this->courseService->update(
            $id,
            UpdateCourseCommand::fromArray($request->validated()),
            $this->requestActorInfo($request)
        );

        return $this->success(new CourseResource($course), '更新成功');
    }

    #[Permission(code: 'course:delete', name: '删除课程', menuCode: 'course')]
    public function destroy(Request $request, int $id): JsonResponse
    {
        $result = $this->courseService->delete($id, $this->requestActorInfo($request));
        if (! $result) {
            return $this->error(CourseErrorCode::COURSE_STATUS_INVALID, '删除失败');
        }

        return $this->success(null, '删除成功');
    }
}
```

Controller 要点：
- 继承 `BaseController`，使用 `success()`、`error()`、`paginate()` 返回统一格式
- `use ResolvesRequestActorInfo` 提供 `$this->requestActorInfo($request)`
- 每个方法加 `#[Permission]` 注解，运行 `permission:scan` 后自动录入权限表
- Request 验证类放 `Interfaces/Requests/`，Resource 输出类放 `Interfaces/Resources/`

### 8. 模块接入 — ServiceProvider

新模块必须创建 ServiceProvider，完成接口绑定：

```text
Modules/Course/app/Providers/CourseServiceProvider.php
```

```php
class CourseServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path('Course', 'database/migrations'));
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);

        // 仓储绑定
        $this->app->bind(CourseRepositoryInterface::class, CourseRepository::class);
    }
}
```

路由注册：

```text
Modules/Course/app/Providers/RouteServiceProvider.php
Modules/Course/routes/api.php
```

```php
// routes/api.php
use Illuminate\Support\Facades\Route;

Route::middleware(['admin.permission'])->group(function () {
    Route::apiResource('courses', CourseController::class);
});
```

### 9. 异常处理

异常在 `bootstrap/app.php` 统一处理，Controller 和 Service 不需要 catch。按日志级别分三类：

```text
校验类（可预期、高频，不记应用日志）
  EntityNotFoundException / DuplicateEntityException / InvalidInputException (extends BusinessException)
  -> bootstrap/app.php 渲染 JSON，getLogLevel=null 不记日志

WarningException（鉴权类，记 warning，不带 trace）
  -> 渲染 JSON，记 warning（code/data/url/method）

ErrorException（系统类，记 error，带 trace）
  -> 渲染 JSON，记 error（code/data/url/method + trace）

ValidationException（Laravel 表单验证失败）
  -> bootstrap/app.php 渲染 422 JSON，不记应用日志

\InvalidArgumentException（来自 Modules\ 或 Shared\ 命名空间）
  -> bootstrap/app.php 渲染 400 JSON，不记应用日志
```

快捷方法按级别分布在三个类上：

```php
// 校验类（BusinessException，不记日志）
throw BusinessException::notFound('课程不存在');         // 数据不存在，响应 404
throw BusinessException::alreadyExists('课程名称已存在'); // 数据已存在
throw BusinessException::paramInvalid('参数错误');        // 参数校验失败

// 鉴权类（WarningException，记 warning）
throw WarningException::forbidden('无操作权限');         // 403
throw WarningException::unauthorized();                  // 401

// 系统类（ErrorException，记 error）
throw ErrorException::dbError('数据库查询失败');
throw ErrorException::serviceBusy();

// 自定义错误码时，按场景选对应级别的异常类
throw new WarningException(CourseErrorCode::COURSE_STATUS_INVALID);
```

Entity 中用 `AssertsNotBlank` trait 抛 `\InvalidArgumentException`，由全局处理器自动转 400：

```php
self::assertNotBlank($name, '课程名称'); // name 为空时抛 InvalidArgumentException
```

### 10. 测试

测试文件放在 `Modules/Course/tests/` 下：

```text
tests/Unit/Domain/Entities/CourseTest.php          — 测试实体业务规则
tests/Unit/Application/Services/CourseServiceTest.php — 测试 Service 用例编排
tests/Feature/CourseControllerTest.php              — HTTP 端到端测试
```

Service 测试示例：

```php
class CourseServiceTest extends TestCase
{
    private CourseRepositoryInterface&MockObject $repo;
    private TransactionManagerInterface&MockObject $tx;
    private OperationLogService&MockObject $logService;
    private CourseService $service;

    protected function setUp(): void
    {
        $this->repo = $this->createMock(CourseRepositoryInterface::class);
        $this->tx = $this->createMock(TransactionManagerInterface::class);
        $this->logService = $this->createMock(OperationLogService::class);

        // 让事务管理器直接执行闭包
        $this->tx->method('run')->willReturnCallback(fn (\Closure $c) => $c());

        $this->service = new CourseService($this->repo, $this->tx, $this->logService);
    }

    public function test_create_course(): void
    {
        $command = new CreateCourseCommand(name: '数学');
        $this->repo->expects($this->once())->method('save')->willReturnCallback(
            function (Course $course): Course {
                $course->setId(new CourseId(1));
                return $course;
            }
        );

        $course = $this->service->create($command);

        $this->assertEquals('数学', $course->getName());
    }
}
```

Controller 测试示例：

```php
class CourseControllerTest extends TestCase
{
    public function test_store_course(): void
    {
        $this->postJson('/api/admin/courses', [
            'name' => '数学',
            'price' => 100,
        ])->assertStatus(200)
          ->assertJson(['code' => 0]);
    }
}
```

运行测试：

```bash
./vendor/bin/phpunit --testsuite Unit
./vendor/bin/phpunit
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
实体共享行为       -> Domain/Entities/Concerns（trait）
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

## API 接口文档

项目使用 Scramble 自动生成接口文档，前端对接时访问：

```text
文档页面：http://你的域名/docs/api
OpenAPI JSON：http://你的域名/docs/api.json
```

### 认证

文档页面右上角有 Authorize 按钮，输入 JWT Token 后即可在页面内测试所有接口。

### 开发新接口时的文档规范

Scramble 会自动从代码推断文档，但以下两处需要手动补充中文说明：

**1. FormRequest 加 `attributes()` 方法**

每个 FormRequest 里加字段中文映射，请求参数文档会自动显示中文：

```php
class StoreCourseRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:100'],
            'category_id' => ['required', 'integer'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => '课程标题',
            'category_id' => '分类ID',
            'description' => '课程描述',
            'status' => '状态',
        ];
    }
}
```

**2. 无 FormRequest 的查询参数用 `@queryParam` 注解**

`index` 等列表接口通常没有 FormRequest，在 Controller 方法上加注解：

```php
/**
 * @queryParam keyword string 搜索关键词
 * @queryParam status int 状态：0-禁用，1-启用
 * @queryParam page int 页码，默认1
 * @queryParam per_page int 每页条数，默认15
 */
public function index(Request $request): JsonResponse
```

**3. 无需登录的接口加 `@unauthenticated`**

```php
/**
 * @unauthenticated
 */
public function login(LoginRequest $request): JsonResponse
```

### 不需要额外操作的

- **store/update 的请求参数**：自动从 FormRequest rules 读取
- **响应结构**：自动从 Resource `toArray()` 读取
- **新接口自动出现**：Scramble 扫描路由，新增接口无需配置

### 文档评审检查

```text
1. FormRequest 是否有 attributes()？
2. index 的查询参数是否有 @queryParam 注解？
3. 公开接口是否有 @unauthenticated？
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
