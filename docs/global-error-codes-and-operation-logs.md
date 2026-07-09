# 全局错误码和操作日志规范

本文档用于约束后续课程、题库、考试、订单、支付等业务模块的错误码和操作日志，避免每个模块自行定义返回格式和日志结构。

## 全局错误码

所有接口错误响应统一使用：

```json
{
  "code": 100001,
  "message": "参数校验失败",
  "data": {}
}
```

成功响应固定：

```json
{
  "code": 0,
  "message": "操作成功",
  "data": {}
}
```

### 编码规则

错误码为 6 位数字：

```text
前 2 位：业务域
中 2 位：子模块
后 2 位：错误序号
```

当前分段：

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

核心文件：

```text
src/Shared/Domain/Exceptions/ErrorCode/ErrorCodeModule.php
src/Shared/Domain/Exceptions/ErrorCode/ErrorCodeRegistry.php
src/Shared/Domain/Exceptions/ErrorCode/SystemErrorCode.php
src/Shared/Domain/Exceptions/ErrorCode/AuthErrorCode.php
src/Shared/Domain/Exceptions/ErrorCode/AuditErrorCode.php
```

### 使用方式

不要直接返回裸数字错误码。

错误：

```php
return response()->json(['code' => 403, 'message' => '没有权限'], 403);
throw new WarningException(100001, '参数错误'); // 裸数字 + 校验类不该用 WarningException
```

正确：

```php
return $this->error(AuthErrorCode::PERMISSION_DENIED);
throw BusinessException::paramInvalid('参数错误'); // 校验类走 BusinessException（不记日志）
throw WarningException::forbidden();               // 鉴权类才用 WarningException（记 warning）
```

新增业务错误码时：

```text
1. 在对应业务域创建错误码枚举，如 CourseErrorCode
2. 枚举实现 ErrorCodeInterface
3. 在 ErrorCodeRegistry::enumModules() 注册枚举和业务域
4. 运行测试，ErrorCodeRegistryTest 会校验分段和重复值
```

## 操作日志

操作日志是跨业务域的审计能力，不属于某一个业务模块，所以基础能力放在 `src/Shared`。

核心文件：

```text
src/Shared/Domain/OperationLogs/BusinessDomain.php
src/Shared/Domain/OperationLogs/OperationAction.php
src/Shared/Domain/OperationLogs/OperationLog.php
src/Shared/Application/Commands/RecordOperationLogCommand.php
src/Shared/Application/Queries/OperationLogQuery.php
src/Shared/Application/Services/OperationLogService.php
src/Shared/Domain/Repositories/OperationLogRepositoryInterface.php
src/Shared/Infrastructure/Persistence/Eloquent/Models/OperationLogModel.php
src/Shared/Infrastructure/Persistence/Eloquent/Repositories/OperationLogRepository.php
database/migrations/2026_05_19_000001_create_operation_logs_table.php
```

### 表结构重点

```text
business_domain  业务域：system/course/question_bank/exam/order/payment
business_type    业务类型：admin_user/course/exam/order
business_id      业务主键
action           操作类型：create/update/delete/assign/sync
description      操作描述
operator_id      操作人 ID
operator_name    操作人名称
target_type      目标对象类型
target_id        目标对象 ID
before_values    操作前数据
after_values     操作后数据
changed_values   字段变更明细
created_at       日志创建时间，也作为后台查询和排序的操作时间
```

接口响应会同时返回原始值和展示名称：

```text
business_domain        system
business_domain_label  系统管理
business_type          admin_user
business_type_label    用户管理
target_type            role
target_type_label      角色管理
action                 update
action_label           更新
```

业务类型中文名统一维护在：

```text
src/Shared/Domain/OperationLogs/BusinessTypeLabel.php
```

新增业务类型时，在对应业务域下补充映射。例如新增课程章节日志：

```php
'course' => [
    'course_chapter' => '课程章节',
],
```

### 记录示例

操作日志由 Application Service 通过 `RecordsOperationLog` trait 记录，Controller 不直接调用 `OperationLogService`。需要记录日志的业务对象实现 `OperationLogSubjectInterface`。

核心 trait：

```text
src/Shared/Application/Services/Concerns/RecordsOperationLog.php
```

实体需要提供：

```text
operationLogBusinessDomain  业务域
operationLogBusinessType    业务类型
operationLogTargetType      目标类型
operationLogTargetLabel     目标中文名
operationLogTargetId        目标 ID
operationLogTargetName      目标名称
operationLogValues          字段快照
```

其中 `operationLogBusinessDomain()` 和 `operationLogTargetId()` 可通过 `SystemOperationLogSubject`（或后续模块的同名 trait）自动提供，实体只需实现剩余方法。

调用示例：

```php
// Controller 只传递操作人信息
$course = $this->courseService->update(
    $id,
    UpdateCourseCommand::fromArray($request->validated()),
    $this->requestActorInfo($request)
);
```

```php
// Application Service（使用 RecordsOperationLog trait）
$this->recordOperationLog(OperationAction::UPDATE, $beforeCourse, $course, $requestInfo);
```

`requestActorInfo()` 由共享 Controller concern 提供：

```text
src/Shared/Interfaces/Controllers/Concerns/ResolvesRequestActorInfo.php
```

`RecordsOperationLog` trait 要求使用方实现 `getOperationLogService(): OperationLogService` 方法，确保依赖明确。

`OperationLogService` 会根据前后对象的 `operationLogValues()` 自动生成：

```json
{
  "name": {
    "before": "旧课程名",
    "after": "新课程名"
  }
}
```

### 查询接口

当前 System 模块提供后台查询入口：

```text
GET /api/admin/operation-logs
GET /api/admin/operation-logs/{id}
```

常用筛选参数：

```text
business_domain=course
business_type=course
business_id=10
action=update
operator_id=1
target_type=course
target_id=10
keyword=数学
start_time=2026-05-19 00:00:00
end_time=2026-05-19 23:59:59
```

时间范围筛选基于 `created_at`，操作日志不再单独维护 `occurred_at` 字段。

## 行为日志

行为日志用于记录用户行为轨迹，和操作日志分开：

```text
操作日志：审计数据变更，回答“谁改了什么”
行为日志：记录用户动作，回答“谁在什么时候做了什么行为”
```

典型行为：

```text
backend_login   登录后台
backend_logout  退出后台
api_access      访问无明确权限编码的后台接口
system:*        带权限注解的后台接口，如 system:role:update
```

核心文件：

```text
src/Shared/Domain/BehaviorLogs/BehaviorLog.php
src/Shared/Domain/BehaviorLogs/BehaviorType.php
src/Shared/Application/Commands/RecordBehaviorLogCommand.php
src/Shared/Application/Queries/BehaviorLogQuery.php
src/Shared/Application/Services/BehaviorLogService.php
src/Shared/Domain/Repositories/BehaviorLogRepositoryInterface.php
src/Shared/Infrastructure/Persistence/Eloquent/Models/BehaviorLogModel.php
src/Shared/Infrastructure/Persistence/Eloquent/Repositories/BehaviorLogRepository.php
database/migrations/2026_05_21_000002_create_behavior_logs_table.php
```

表结构重点：

```text
action_name      行为 ID，如 backend_login、backend_logout、system:role:update
action_label     行为名称
user_id          执行用户 ID
user_name        执行用户名称
path             请求路径
method           请求方法
status_code      响应状态码
request_id       请求 ID
data             少量补充数据，JSON 格式
ip               IP
user_agent       User-Agent
created_at       操作时间
```

设计原则：常用查询字段单独建列，`data` 只放少量补充信息，避免变成臃肿的万能字段。

后端自动记录：

```text
POST /api/admin/login   登录成功后记录 backend_login
POST /api/admin/logout  退出请求记录 backend_logout
带 #[Permission] 的后台接口  自动记录权限编码，如 system:role:update
```

后台路由统一使用 `admin.auth` 和 `admin.permission` 中间件组。`admin.permission` 内的接口如果没有权限配置，默认拒绝访问。

系统行为日志不提供前端上报入口。只有点击动作触发了后台接口请求，后端才能自动记录；纯前端交互如果没有请求后端，后端天然无法感知。

后台查询入口：

```text
GET /api/admin/behavior-logs
GET /api/admin/behavior-logs/{id}
```

常用筛选参数：

```text
action_name=system:role:update
user_id=1
path=/api/admin/roles/1
method=PUT
keyword=role
start_time=2026-05-21 00:00:00
end_time=2026-05-21 23:59:59
```

## 审计日志保留期

操作日志和行为日志都属于审计数据，不能在业务代码里随意删除。统一使用清理命令按保留期处理：

```bash
php artisan audit:logs:prune --days=180 --type=all
```

参数说明：

```text
--days  保留最近多少天，必须大于 0
--type  清理范围：all、operation、behavior
```

生产环境建议通过定时任务执行，例如每天凌晨清理 180 天以前的日志。不同业务如果有更长合规保留要求，应先调整命令参数或单独归档，再执行清理。

## 后续模块接入要求

课程、题库、考试、订单、支付模块都要遵守：

```text
1. 错误码必须定义成枚举并注册到 ErrorCodeRegistry
2. Controller/Middleware 不允许直接返回裸数字错误码
3. 涉及新增、修改、删除、分配、状态变更的业务动作都要记录操作日志
4. 操作日志必须带 business_domain，便于按课程、考试、订单等业务域查询
5. 修改类操作尽量提供 before_values 和 after_values，方便审计字段变更
6. 用户触发后台接口的关键行为通过 BehaviorLogMiddleware 自动记录，不提供前端行为日志上报接口
7. C 端学习进度、视频心跳等高频业务数据不写入行为日志，必须进入对应业务域的数据表或事件流
```
