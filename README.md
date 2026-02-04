# 计算中间平台

基于 Laravel 11 + DDD + 模块化架构的企业级后台管理系统

## 技术栈

- **框架**: Laravel 11.x
- **PHP 版本**: 8.4+
- **架构模式**: 领域驱动设计 (DDD) + 模块化
- **模块化**: nwidart/laravel-modules
- **数据库**: MySQL 8.0+
- **认证**: JWT (tymon/jwt-auth)
- **权限控制**: Casbin RBAC

## 项目架构

采用 **模块化 + DDD 四层架构**，每个业务模块独立包含完整的 DDD 分层：

```
Modules/{ModuleName}/app/
├── Domain/           # 领域层 - 核心业务逻辑
├── Application/      # 应用层 - 业务用例协调
├── Infrastructure/   # 基础设施层 - 技术实现
└── Interfaces/       # 接口层 - 外部交互
```

## 目录结构

```
.
├── app/                              # Laravel 核心（仅保留框架必需）
│   ├── Http/                         # 框架 HTTP 基础
│   │   └── Controllers/
│   │       └── Controller.php        # 基础控制器
│   └── Providers/
│       └── AppServiceProvider.php    # 应用服务提供者
│
├── Modules/                          # 业务模块目录
│   └── System/                       # 系统管理模块
│       ├── app/                      # 模块业务代码
│       │   ├── Application/          # 应用层
│       │   │   └── Services/         # 应用服务
│       │   │       ├── AdminUserService.php
│       │   │       ├── AuthService.php
│       │   │       ├── MenuService.php
│       │   │       ├── PermissionService.php
│       │   │       └── RoleService.php
│       │   │
│       │   ├── Console/              # 控制台命令
│       │   │   └── Commands/
│       │   │       └── ScanPermissionsCommand.php
│       │   │
│       │   ├── Domain/               # 领域层
│       │   │   ├── Entities/         # 实体
│       │   │   │   ├── AdminUser.php
│       │   │   │   ├── Menu.php
│       │   │   │   ├── Permission.php
│       │   │   │   └── Role.php
│       │   │   ├── Repositories/     # 仓储接口
│       │   │   ├── Services/         # 领域服务
│       │   │   └── ValueObjects/     # 值对象
│       │   │
│       │   ├── Infrastructure/       # 基础设施层
│       │   │   ├── Authorization/    # 权限实现 (Casbin)
│       │   │   └── Persistence/      # 数据持久化
│       │   │       └── Repositories/ # 仓储实现
│       │   │
│       │   ├── Interfaces/           # 接口层
│       │   │   ├── Controllers/      # 控制器
│       │   │   ├── Middleware/       # 中间件
│       │   │   ├── Requests/         # 请求验证类
│       │   │   └── Resources/        # API 资源类
│       │   │
│       │   ├── Providers/            # 模块服务提供者
│       │   └── Shared/               # 模块内共享组件
│       │       ├── Attributes/       # 自定义属性
│       │       └── Enums/            # 枚举类
│       │
│       ├── config/                   # 模块配置
│       ├── database/                 # 数据库迁移/种子
│       ├── routes/                   # 模块路由
│       └── tests/                    # 模块测试
│           ├── Feature/              # 功能测试
│           └── Unit/                 # 单元测试
│
├── src/                              # 全局共享内核
│   └── Shared/
│       └── Domain/
│           └── Exceptions/           # 共享异常
│               ├── BusinessException.php
│               ├── ErrorCodeInterface.php
│               ├── ErrorException.php
│               ├── WarningException.php
│               └── ErrorCode/        # 错误码定义
│
├── config/                           # Laravel 配置
│   ├── casbin/                       # Casbin 模型配置
│   ├── casbin.php                    # Casbin 主配置
│   ├── jwt.php                       # JWT 配置
│   └── modules.php                   # 模块配置
│
├── database/                         # 全局数据库（迁移已移至模块）
├── routes/                           # 全局路由
│   └── api.php                       # API 路由入口
└── tests/                            # 全局测试
```

## 架构分层说明

### 领域层 (Domain)
**位置**: `Modules/{Module}/app/Domain/`

核心业务逻辑层，包含：
- **Entities**: 领域实体，封装业务规则
- **ValueObjects**: 不可变值对象
- **Repositories**: 仓储接口定义
- **Services**: 跨实体的领域服务

### 应用层 (Application)
**位置**: `Modules/{Module}/app/Application/`

协调领域层完成业务用例：
- 编排领域对象完成业务流程
- 处理事务边界
- 不包含核心业务逻辑

### 基础设施层 (Infrastructure)
**位置**: `Modules/{Module}/app/Infrastructure/`

技术实现细节：
- **Persistence**: 仓储实现、Eloquent 模型
- **Authorization**: 权限适配器
- 第三方服务集成

### 接口层 (Interfaces)
**位置**: `Modules/{Module}/app/Interfaces/`

系统与外界的交互接口：
- **Controllers**: HTTP 控制器
- **Requests**: 表单验证类
- **Resources**: API 响应资源
- **Middleware**: HTTP 中间件

## 开发新功能流程

### 1. 确定所属模块
确定新功能属于哪个业务模块，如不存在则创建新模块：
```bash
php artisan module:make NewModule
```

### 2. 领域层开发 (Domain)
```php
// Modules/{Module}/app/Domain/Entities/NewEntity.php
namespace Modules\{Module}\Domain\Entities;

class NewEntity
{
    private string $name;
    
    public function __construct(string $name)
    {
        $this->setName($name);
    }
    
    // 业务规则封装在实体内部
}
```

### 3. 基础设施层实现 (Infrastructure)
实现仓储接口、Eloquent 模型等技术细节。

### 4. 应用层开发 (Application)
```php
// Modules/{Module}/app/Application/Services/NewEntityService.php
namespace Modules\{Module}\Application\Services;

class NewEntityService
{
    public function __construct(
        private NewEntityRepositoryInterface $repository
    ) {}
    
    public function create(array $data): NewEntity
    {
        // 编排领域对象
    }
}
```

### 5. 接口层开发 (Interfaces)
创建控制器、请求验证类、响应资源类。

### 6. 注册路由
```php
// Modules/{Module}/routes/api.php
Route::apiResource('new-entities', NewEntityController::class);
```

## 异常处理规范

### 异常类型
- **BusinessException**: 通用业务异常（默认日志级别: error）
- **WarningException**: 警告级异常（日志级别: warning）
- **ErrorException**: 错误级异常（日志级别: error）

### 使用示例
```php
use Shared\Domain\Exceptions\WarningException;
use Shared\Domain\Exceptions\BusinessException;

// 抛出警告异常
throw new WarningException(100001, '数据不存在');

// 抛出业务异常
throw new BusinessException(100002, '操作失败');
```

## 权限系统

基于 Casbin RBAC 模型，通过注解自动注册权限：

```php
#[Permission(code: 'system:user:list', name: '用户列表', menuCode: 'system_user')]
public function index(): JsonResponse
```

扫描并注册权限：
```bash
php artisan permissions:scan
```

## 环境配置

### 开发环境
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan permissions:scan
php artisan serve
```

### Docker 环境
```bash
docker-compose up -d
docker exec php84-fpm sh -c "cd /home/user/www/calculation-middle-platform && composer install"
docker exec php84-fpm sh -c "cd /home/user/www/calculation-middle-platform && php artisan migrate"
```

## 测试

```bash
# 运行所有测试
php artisan test

# 运行模块测试
php artisan test Modules/System/tests

# 代码覆盖率
php artisan test --coverage
```

## API 响应格式

### 成功响应
```json
{
    "code": 0,
    "message": "操作成功",
    "data": {}
}
```

### 分页响应
```json
{
    "code": 0,
    "message": "操作成功",
    "data": {
        "list": [],
        "total": 100,
        "page": 1,
        "per_page": 15
    }
}
```

### 错误响应
```json
{
    "code": 100001,
    "message": "错误信息",
    "data": null
}
```

## 许可证

MIT License
