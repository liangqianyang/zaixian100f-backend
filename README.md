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

四层定位与依赖方向一览：

| 层 | 定位 | 知道什么 / 不知道什么 |
|---|---|---|
| **Domain** | 业务模型与规则 | 只懂业务；不懂框架、数据库、HTTP |
| **Application** | 用例编排 | 编排 Domain + Port；不懂技术实现细节 |
| **Infrastructure** | 技术实现 | 实现 Port / 仓储；懂框架、DB、SDK |
| **Interfaces** | 外部入口与适配 | 翻译 HTTP/CLI 输入输出，调度 Application |

依赖方向：`Interfaces → Application → Domain`；`Infrastructure` 实现 Domain/Application 的接口，由 Provider 绑定注入。

### Domain —— 业务模型与规则

只表达业务概念、业务不变量、业务规则，与技术实现完全无关。

子目录：

- `Entities`：实体（有唯一标识、有生命周期），如 `AdminUser`、`Config`
- `ValueObjects`：值对象（无标识、不可变），如 `Email`、`UserId`、`ConfigEnv`
- `Repositories`：仓储**接口**，只声明持久化能力，不写实现
- `Contracts`：领域对象需要的外部能力接口，如 `PasswordHasherInterface`
- `Events`：领域事件

**不放**：Eloquent Model、Facade、Request/Response、JWT/Casbin 具体实现。

**什么时候用到 Domain：**

- 出现一个需要被多服务/多模块引用的**业务概念** → 抽成 Entity
- 一个值有**不变量约束**（邮箱必须合法、金额不能为负、状态只能 A→B）→ ValueObject，把校验关进构造器
- 需要一个**强类型的业务标识**到处传递（避免裸 `int` 当 id）→ ValueObject（`UserId`、`ConfigId`）

### Application —— 用例编排

把一个业务用例串起来：读仓储 → 操作实体 → 调端口 → 写仓储。不处理 HTTP，也不关心具体技术。

子目录：

- `Services`：应用服务，用例入口（编排实体、仓储、端口）
- `Commands`：**写**操作输入对象（`CreateXxxCommand`）
- `Queries`：**读**操作输入对象（`ListXxxQuery`）
- `DTOs`：应用层输出对象（`OrderDetailDTO`）
- `Ports/Outbound`：应用层调用外部能力的**接口**

**不放**：Facade、Eloquent Model、Request、JWT/Casbin 实现。

`Ports/Outbound` 是 Application 向外发起调用的端口，由 Infrastructure 实现。现有对应关系：

```text
TokenServiceInterface        -> Infrastructure/Authentication/JwtTokenService
PolicyEnforcerInterface      -> Infrastructure/Authorization/CasbinPolicyEnforcer
PolicySynchronizerInterface  -> Infrastructure/Authorization/CasbinPolicySynchronizer
CurrentEnvProviderInterface  -> Infrastructure/Support/CurrentEnvProvider       (Common 模块)
PermissionScannerInterface   -> Interfaces/Scanners/ControllerPermissionScanner
```

**什么时候用到 Application：**

- Controller 需要执行一个**业务动作** → 写一个 Service 方法
- 一个用例要**跨多个实体/仓储/外部能力**编排 → 由 Service 负责，Controller 不自己拼
- 业务需要某个**外部能力**（发短信、校验权限、读环境），但按规则不能直接依赖框架 → 在 `Ports/Outbound` 定义接口，Service 只依赖接口
- Service 方法开始堆积大量 `array $data`/`array $filters`，或返回不再是单个实体 → 引入 `Commands`/`Queries`/`DTOs`

### Infrastructure —— 技术实现

实现 Domain/Application 的接口（仓储、端口），封装一切框架与外部 SDK。**Facade、Eloquent、SDK 只允许出现在这一层。**

按职责拆子目录（判断时从上往下问，命中即归位）：

| 子目录 | 放什么 | 什么时候用到 |
|---|---|---|
| `Persistence/Eloquent` | Eloquent Model、Repository 实现 | **凡是「读写数据库」** —— 建表、CRUD、分页查询 |
| `Authentication` | 身份识别 / 签发 | **凡是「识别或签发身份」** —— JWT 签发与解析 |
| `Authorization` | 鉴权引擎 | **凡是「判断能不能做」** —— Casbin 策略、角色权限判定 |
| `Security` | 加密 / 哈希 / 签名 | **凡是「密码学操作」** —— 密码哈希、AES 加解密、签名校验 |
| `Support` | 框架上下文 / 外部 SDK 适配器 | **Application 要的某个 Port 实现，但不归上面四类** —— 读运行环境、读当前机构/操作人、读时间、调 OSS/SMS 等三方 |

> **`Support` 判断口诀**：走「Port → Adapter」、又不归库/认证/授权/安全 → 落 `Support`。
> 例如配置模块要按当前环境回退，需要一个 `CurrentEnvProviderInterface`，它的实现 `CurrentEnvProvider`（内部用 `App::environment()`）就放 `Support`。
> 以后 TenantContext（取当前机构 id）、`ClockInterface`（读时间）、`ObjectStorageInterface`（OSS）等都会落在这里。

**不放**：业务规则（属于 Domain）、用例编排（属于 Application）。

### Interfaces —— 外部入口与适配

处理一切与外部世界（HTTP、CLI）的交接：解析输入、调度 Application、格式化输出。

子目录：

- `Controllers`：HTTP 控制器（调度 Application Service）
- `Requests`：Form Request（参数校验）
- `Resources`：API Resource（输出格式化、敏感字段脱敏）
- `Middleware`：中间件
- `Console/Commands`：Artisan 命令
- `Attributes`：PHP 8 Attribute（如 `#[Permission]`）
- `Scanners`：输入适配器（如扫描控制器权限注解）

**规则**：Controller **不直接调用 Repository**，一律走 Application Service；Controller 只做「翻译」—— Request → Command → Service → Entity/DTO → Resource。

**什么时候用到 Interfaces：**

- 出现一个 **HTTP / Artisan 入口** → Controller / Command
- 需要把外部输入**转成 Command/Query** → Request
- 需要把 Application 输出**转成 JSON / 做脱敏** → Resource

## 数据库字段约定

建表字段类型统一遵循：

- **枚举字段（值集合封闭、不扩展）**：`unsignedTinyInteger` + `->comment()` 注释含义，PHP 端用 backed enum 映射。

  ```php
  $table->unsignedTinyInteger('status')->default(1)->comment('状态 1启用 0禁用');

  // PHP 端 backed enum 映射，保证类型安全
  enum ConfigEnv: int
  {
      case Common = 0;
      case Dev = 1;
      case Test = 2;
      case Prod = 3;
  }
  ```

- **标签/键名字段（值集合开放、会扩展）**：`varchar` 短码，自明可读。如 `group`、`key`、`code`、`tag`。
- **布尔字段**：`boolean`。如 `is_show`、`is_secret`。
- **不用 MySQL `ENUM`**：本项目测试用 SQLite，`ENUM` 在 SQLite 下无约束、降级为字符串，生产/测试行为不一致；且修改枚举值需要 `ALTER TABLE`。

判断依据：**值集合封闭用 `tinyint`，值集合开放用 `varchar`**。

## 代码规范

- **类常量必须声明类型**（PHP 8.3 typed class constants）。项目基于 PHP 8.4，所有类常量都要带类型，禁止裸常量：

  ```php
  // ✓ 正确
  protected const string ENTITY_LABEL = '角色';
  private const int TTL = 3600;
  private const array FILLABLE = ['name', 'status'];

  // ✗ 错误（PhpStorm 报 Missing class constant type）
  protected const ENTITY_LABEL = '角色';
  private const TTL = 3600;
  ```

- **函数/方法必须有注释**：每个函数/方法用 PHPDoc 块注释说明用途；关键或复杂的业务逻辑用行内注释说明意图（写「为什么」，而不是复述代码）。

  ```php
  /** 按 type 转型后的值。 */
  public function getTypedValue(): mixed
  {
      return $this->type->cast($this->value);
  }

  /**
   * 敏感项解密；解密失败返回空串并记日志，
   * 避免单条坏数据拖垮整组读取。
   */
  private function resolveValue(ConfigModel $model): string
  {
      if (! $model->is_secret) {
          return (string) $model->value; // 非敏感直接返回
      }
      // ...
  }
  ```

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

## 两种 "Command" 不要混淆

项目里有两个都叫 Command 的目录，是**两种完全不同的东西**，只是词源不同（Laravel 的 CLI 指令 vs CQRS 的写操作意图）：

| 目录 | 是什么 | 形态 | 触发方式 |
|---|---|---|---|
| `Interfaces/Console/Commands/` | **Artisan 终端命令** | 继承 `Illuminate\Console\Command`，带 `$signature` / `handle()` | 终端 `php artisan xxx` |
| `Application/Commands/` | **写操作的入参对象** | 普通 `readonly class`，只装数据 | Controller 把 Request 转成它喂给 Service |

两者分属不同层、不同命名空间，实际不冲突。靠命名也能区分：终端命令用动作动词（`ScanPermissionsCommand`、`MakeDddModuleCommand`），入参对象用 CRUD 动词（`CreateCourseCommand`、`UpdateRoleCommand`）。

> 详细解释见 `docs/team-training-laravel-ddd.md`。

## 易忘目录名：Ports / Outbound / Concerns

这几个目录名来自架构模式约定，初学容易忘，集中解释。

### Ports / Outbound —— 应用层对外的"插座"

`Application/Ports/Outbound/*Interface.php` 是应用层**主动调用外部能力**时定义的接口（来自"端口与适配器 / 六边形架构"）。

- **Port（端口）**：抽象的对外接口，像插座——应用只认插座形状，不问插头是谁造的。
- **Outbound（出站）**：方向是"应用 → 外部"（应用调 JWT、Casbin、运行环境、OSS…）；与之相对的"入站（外部 → 应用）"由 Controller / Artisan 直接承担，暂未单建。

它存在的意义是**依赖倒置**：Application 想用 `App::environment()`，但分层规则禁止它碰 Facade，于是定义一个端口，由 Infrastructure 实现并注入。例：

```text
Application/Ports/Outbound/CurrentEnvProviderInterface.php   ← 端口（接口，纯业务）
Infrastructure/Support/CurrentEnvProvider.php                ← 适配器（实现，才允许用 Facade）
```

现有出站端口：`TokenServiceInterface`、`PolicyEnforcerInterface`、`PolicySynchronizerInterface`、`PermissionScannerInterface`、`CurrentEnvProviderInterface`。

**记忆口诀**：应用层要调外部能力、又不能直接依赖框架 → 建一个 Port，Infra 实现，Provider 绑定。

### Concerns —— trait 的目录

任何叫 `Concerns/` 的目录，里面都是 **trait（可组合的代码片段）**，没有别的。命名沿袭 Laravel 框架惯例（如 `Illuminate\Database\Eloquent\Concerns`），"concern"即横向关注点。

trait 跟着它服务的对象分目录，不堆在一起：

| 目录 | 服务对象 | 例子 |
|---|---|---|
| `Domain/Entities/Concerns/` | 实体 | `HasIdentity`（id 只能注入一次）、`HasStatusToggle`（启停切换） |
| `Application/Commands/Concerns/` | Command | `ParsesNullableFields`（区分"未传"与"传 null"） |
| `Interfaces/Controllers/Concerns/` | Controller | `ResolvesRequestActorInfo`（从请求解析操作人） |
| `src/Shared/Application/Services/Concerns/` | 跨模块 Service | `RecordsOperationLog`（记操作日志） |

**记忆口诀**：`Concerns = trait 目录`，放哪一层就只服务那一层的对象；它是**水平组合**（多个 trait 拼装能力），不是父子继承。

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

## Entity / DTO / Resource：响应数据怎么流转

这三个都跟"数据"有关，但是响应链路上的**三个工位**，不是竞争关系：

| | 是什么 | 所在层 | 形态 | 关心 HTTP? |
|---|---|---|---|---|
| **Entity** | 领域实体（业务对象） | Domain | 有行为/不变量的类 | 否 |
| **DTO** | 数据传输对象（组合 / 跨层搬运） | Application | 普通 `readonly class` | 否 |
| **Resource** | 响应格式化 + 脱敏器 | Interfaces | 继承 `JsonResource` | **是** |

流转链路：

```text
Service 返回:   Entity（简单 CRUD）   或   DTO（组合多个对象 / 跨层传递）
                                            ↓
Controller 包:                            Resource（格式化 + 脱敏）
                                            ↓
                                         JSON 响应
```

真实例子（`ConfigController`）：Service 返回 `Config` 实体 → Controller `new ConfigResource($config)` → Resource 里 `maskedValue()` 给敏感值打码 → JSON。

**什么时候用哪个**：

- **单个实体的增删改查** → Service 直接返回 **Entity**，Controller 用 **Resource** 包一层（多数情况，不强制 DTO）。
- **一个返回要拼多个对象 / 跨层带一组数据** → 先用 **DTO** 聚合（如 `LoginResult` = token + 用户），再交给 Resource。
- **输出给前端的 JSON** → 最后一步**必经 Resource**，脱敏/格式化都在这里。

**记忆口诀**：DTO 是层间搬数据的箱子（不懂 HTTP）；Resource 是 HTTP 出口的格式化 + 脱敏器；Service 多数直接吐 Entity，需要组合时才上 DTO。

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
JWT / 登录态                      -> Infrastructure/Authentication
Casbin / 权限判定                 -> Infrastructure/Authorization
密码哈希 / 加密 / 签名            -> Infrastructure/Security
环境/时间/当前机构/三方 SDK 适配   -> Infrastructure/Support（实现 Application Port）
Controller、Request、Resource    -> Interfaces/*
Artisan Command                  -> Interfaces/Console/Commands
```

## 培训文档

团队培训材料见：

```text
docs/team-training-laravel-ddd.md
docs/global-error-codes-and-operation-logs.md
```
