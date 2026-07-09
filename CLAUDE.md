# CLAUDE.md — 100分重构开发规范

> 本文件是 **AI 辅助开发与团队协作的统一规范（single source of truth）**。生成或修改代码前先读这里。
> 详细架构见 `README.md`，重构规划/设计见 `docs/`。

## 项目背景
在线100分后台重构：旧 ThinkPHP（`old/zaixian100f`）→ 新 Laravel 11 DDD（`new/zaixian100f-backend` + `new/zaixian100f-admin-new`）。
当前已完成：`System`（认证/RBAC/日志）+ `Common`（P0 配置/文件）。**CRM 排除**。规划见 `docs/refactor-execution-plan.md`。

## 开发环境
- **本机无 PHP**，所有 PHP / artisan / composer 命令走容器：
  ```bash
  docker exec -w "/home/user/www/100分重构/new/zaixian100f-backend" php84-fpm <cmd>
  ```
  （容器是 **sh**，不是 bash；多命令用 `sh -c '...'`）
- 前端 `new/zaixian100f-admin-new` 用 pnpm（本机）。前端 typecheck 受 tsconfig `ignoreDeprecations` 与本机 TS 版本不匹配影响，用 eslint 验证。

## DDD 分层（硬规则）
- 依赖方向：**Interfaces → Application → Domain**；Infrastructure 实现 Domain/Application 的接口。
- **Domain / Application 禁止**直接依赖：Laravel Facade、Eloquent Model、HTTP Request/Response、JWT/Casbin 具体实现。
- 需要外部能力 → Application 定义 **Port**（`Application/Ports/Outbound/*Interface`），Infrastructure 实现，Provider 绑定。
  - 例：取运行环境用 `CurrentEnvProviderInterface`（Infra 的 `CurrentEnvProvider` 才允许用 `App` facade）。
- **Controller 不直连 Repository**，一律走 Application Service。

## 模块
- 新建：`php artisan module:make-ddd <Name>`（生成 DDD 目录 + 路由 `admin/<module>`）。
- 路由：`/api/admin/<module>/...`（RouteServiceProvider 挂 `api` 前缀，`routes/api.php` 挂 `admin/<module>`）。
- 顶层 `composer.json` **不要**写 `Modules\\ => Modules/`（与 nwidart 的 `app/` 结构冲突）；模块类靠 merge-plugin 合并的模块级映射加载。

## 目录结构速查

> 一查即知每个目录放什么。命名由来 / 易混点（Command / Ports / Outbound / Concerns / DTO / Resource）见 `README.md` 概念澄清区。

### 顶层

```text
Modules/       业务模块（每个模块一个 DDD 四层闭环）
src/Shared/    共享内核（跨模块：异常/错误码/日志/Controller 基类/helpers）
app/           Laravel 默认骨架（基本闲置，业务在 Modules）
config/        Laravel 配置（app/auth/db/jwt/casbin/logging…）
database/      全局 migrations/seeders/factories（模块的在 Modules/X/database）
routes/        全局路由（api.php 挂载各模块 admin/<module>）
bootstrap/     框架启动（bootstrap/app.php 含全局异常兜底）
scripts/       工具脚本（architecture 分层检查、git-hooks 提交校验）
docs/          重构文档（执行计划/配置设计/培训/错误码）
tests/         全局测试（模块测试在 Modules/X/tests）
public/ resources/ storage/ vendor/   框架默认（Web 入口/视图/存储/依赖）
```

### 模块内部 `Modules/X/app/`（DDD 四层）

```text
Application/                  用例编排层（不碰 HTTP / 框架）
  Commands/                   写操作入参对象（CreateXxxCommand::fromArray）
    Concerns/                 Command 共享 trait（ParsesNullableFields）
  Queries/                    读操作输入对象（ListXxxQuery）
  DTOs/                       数据传输对象（组合多对象 / 跨层搬运，不懂 HTTP）
  Services/                   应用服务（用例入口，编排实体 + 仓储 + 端口）
  Ports/Outbound/             应用层对外端口【接口】（由 Infrastructure 实现）
Domain/                       业务核心（不懂框架 / DB / HTTP）
  Entities/                   实体（有标识、有生命周期）
    Concerns/                 实体共享 trait（HasIdentity / HasStatusToggle）
  ValueObjects/               值对象（无标识、不可变：UserId / ConfigEnv）
  Repositories/               仓储【接口】（只声明，不实现）
  Contracts/                  领域需要的外部能力接口（PasswordHasherInterface）
  Services/                   领域服务（纯领域计算 / 跨实体业务规则，区别于应用服务）
  Events/                     领域事件
Infrastructure/               技术实现层（Facade / Eloquent / SDK 只允许在这层）
  Persistence/Eloquent/Models/          Eloquent 模型
  Persistence/Eloquent/Repositories/    仓储实现
  Authentication/             身份识别 / 签发（JWT）
  Authorization/              鉴权引擎（Casbin）
  Security/                   加密 / 哈希 / 签名
  Support/                    Port 实现（环境 / 时间 / 三方 SDK），不归上面四类的适配器
Interfaces/                   外部入口与适配层
  Controllers/                HTTP 控制器（调度 Application Service，不直连 Repository）
    Concerns/                 Controller 共享 trait（ResolvesRequestActorInfo）
  Requests/                   Form Request（参数校验）
  Resources/Admin/            API Resource（JSON 格式化 + 脱敏）
  Middleware/                 中间件
  Attributes/                 PHP 8 Attribute（#[Permission]）
  Console/Commands/           Artisan 终端命令（permission:scan）≠ Application/Commands
  Scanners/                   输入适配器（扫控制器权限注解）
Providers/                    服务提供者（接口 → 实现绑定、路由挂载）
```

模块根另有：`config/`、`database/{migrations,seeders,factories}/`、`routes/api.php`、`tests/{Unit,Feature,Support}/`（Unit 按四层再细分）、`resources/`（基本闲置）。

### 共享内核 `src/Shared/`（同四层，跨模块复用，命名空间 `Shared\*`）

放跨模块共用的东西：全局异常与错误码（`Domain/Exceptions/`，含 `ErrorCode/` 枚举 + `ErrorCodeRegistry`）、操作 / 行为日志（`Domain/OperationLogs`、`Domain/BehaviorLogs` + 对应 Service/Model/Resource）、Controller 基类（`Interfaces/Controllers/` 的 `BaseController` / `AdminBaseController`）、事务接口（`Application/Transactions/`）、日志适配（`Infrastructure/Logger/`）、共享 Attribute（`#[Permission]`）、`helpers.php`（`setting()`）。

## Controller 继承体系
- `Shared\Interfaces\Controllers\BaseController`：响应辅助（success/error/fail/paginate），无状态。
- `Shared\Interfaces\Controllers\AdminBaseController`：后台（currentAdminId / currentOrganizationId + ResolvesRequestActorInfo）。
- `Shared\Interfaces\Controllers\ApiBaseController`：前台（P1 待建，currentMember / currentDevice）。
- 模块 Controller **直接 extends 对应端基类**，不各自造 BaseController。

## 代码规范
- **类常量必须声明类型**：`const string FOO = 'bar';`（PHP 8.3 typed constants）。禁止裸常量。
- **函数/方法必须有 PHPDoc 注释**（说明用途）；关键/复杂逻辑加行内注释，写「为什么」、不复述代码。
- **枚举字段**：值集合封闭 → `unsignedTinyInteger` + `->comment()` + PHP backed enum；值集合开放（标签/键名）→ `varchar`；**不用 MySQL ENUM**（SQLite 测试库不兼容）；布尔 → `boolean`。

## 配置与密钥管理
- 第三方密钥 **不入 .env、不进代码**；存 `configs` 表（`is_secret` 用 Laravel `Crypt` 加密），4 台共享库自动同步。
- 统一读取 `setting('group.key')`（`src/Shared/helpers.php`）。**禁止用 `env()` 读业务密钥**。
- 详见 `docs/config-management-design.md`。

## 权限
- 接口加 `#[Permission(code:'模块:资源:动作', name:..., menuCode:...)]`（`Shared\Interfaces\Attributes\Permission`）。
- 扫描入库：`php artisan permission:scan`（扫所有启用模块）。

## 错误码与异常
- 业务异常（`BusinessException` 子类）抛出后由全局兜底（`bootstrap/app.php` 的 render）转 JSON。**不在 Controller/Service 逐个 try-catch**（破坏统一兜底设计）。
- 错误码用枚举（`SystemErrorCode`/`AuthErrorCode`/...），注册到 `ErrorCodeRegistry`。**禁止裸数字错误码**。
- 并发写唯一键时 catch `QueryException`（SQLSTATE `23000`）转业务异常，勿让全局兜底成 500。
- 异常按日志级别归类：校验类（`notFound`/`alreadyExists`/`paramInvalid`，走 `BusinessException`，`getLogLevel=null`）**不记日志**；鉴权类（`WarningException`）记 **warning**（不带 trace）；系统类（`ErrorException`）记 **error**（带 trace）。快捷方法：`BusinessException::notFound/alreadyExists/paramInvalid`、`WarningException::forbidden/unauthorized`、`ErrorException::dbError/serviceBusy/operationFailed`。

## 应用服务 / Command
- 写操作入参用 **Command 对象**（`CreateXxxCommand::fromArray`），不用裸 `array`。
- 无状态的应用服务用 **singleton** 绑定（高频调用如 `setting`），避免重复实例化。
- 缓存读：命中实体缓存值；未命中缓存**负结果**（防穿透）；写入后递增版本号使旧缓存失效。

## 测试 & Git
- 测试隔离库 `zaixian100f_test`：`./vendor/bin/phpunit`。
- 分支：`类型_描述`（下划线）。Commit：`类型: 描述`（feat/fix/dev/test/hotfix）。Git hooks 已启用。

---
深度参考：`README.md`（架构原则/各层职责/权限系统/日志）、`docs/`（重构执行计划、配置设计、模板方案、旧系统问题清单）。
