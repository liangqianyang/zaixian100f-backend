# 计算中间平台

基于 Laravel 11 + DDD 架构的企业级后台管理系统

## 技术栈

- **框架**: Laravel 11.x
- **PHP 版本**: 8.4+
- **架构模式**: 领域驱动设计 (DDD)
- **数据库**: MySQL 8.0+
- **认证**: JWT (tymon/jwt-auth)
- **权限控制**: Casbin RBAC
- **API 文档**: 已移除 Swagger

## 项目架构

采用经典的 DDD 四层架构：

```
app/
├── Domain/           # 领域层 - 核心业务逻辑
├── Application/      # 应用层 - 业务用例协调
├── Infrastructure/   # 基础设施层 - 技术实现
└── Interfaces/       # 接口层 - 外部交互
```

### 各层职责说明

#### 📁 Domain (领域层)
**位置**: `app/Domain/`

核心业务逻辑层，包含：
- **Entities (实体)**: 领域模型对象，如 `AdminUser`、`Role`、`Permission`、`Menu`
- **ValueObjects (值对象)**: 不可变的小对象，如 `Email`、`Phone`、`UserId`
- **Repositories (仓储接口)**: 数据访问抽象接口
- **Services (领域服务)**: 跨实体的业务逻辑

特点：
- 独立于技术实现
- 不依赖任何外部框架
- 包含最核心的业务规则

#### 📁 Application (应用层)
**位置**: `app/Application/`

协调领域层完成具体业务用例：
- **Services**: 应用服务，编排领域对象完成业务流程
- 调用领域服务和仓储
- 处理事务边界
- 不包含核心业务逻辑

#### 📁 Infrastructure (基础设施层)
**位置**: `app/Infrastructure/`

技术实现细节：
- **Persistence**: 数据库实现、Eloquent 模型
- **Authorization**: Casbin 权限适配器
- **Providers**: Laravel 服务提供者
- 第三方服务集成

#### 📁 Interfaces (接口层)
**位置**: `app/Interfaces/`

系统与外界的交互接口：
- **Http/Controllers**: 控制器（仅负责接收请求和返回响应）
- **Http/Requests**: 表单验证类
- **Http/Resources**: API 响应资源转换
- **Console**: 命令行接口

## 目录结构详解

```
.
├── app/
│   ├── Application/              # 应用层
│   │   └── System/Services/      # 系统模块应用服务
│   │       ├── AdminUserService.php
│   │       ├── AuthService.php
│   │       ├── MenuService.php
│   │       ├── PermissionService.php
│   │       └── RoleService.php
│   │
│   ├── Domain/                   # 领域层
│   │   ├── Shared/               # 共享内核
│   │   │   ├── Exceptions/       # 共享异常
│   │   │   └── ValueObjects/     # 共享值对象
│   │   │
│   │   └── System/               # 系统限界上下文
│   │       ├── Entities/         # 实体
│   │       │   ├── AdminUser.php
│   │       │   ├── Menu.php
│   │       │   ├── Permission.php
│   │       │   └── Role.php
│   │       │
│   │       ├── Repositories/     # 仓储接口
│   │       │   ├── AdminUserRepositoryInterface.php
│   │       │   ├── MenuRepositoryInterface.php
│   │       │   ├── PermissionRepositoryInterface.php
│   │       │   └── RoleRepositoryInterface.php
│   │       │
│   │       ├── Services/         # 领域服务
│   │       │   └── AuthorizationService.php
│   │       │
│   │       └── ValueObjects/     # 值对象
│   │           ├── Email.php
│   │           ├── MenuId.php
│   │           ├── Password.php
│   │           ├── PermissionId.php
│   │           ├── Phone.php
│   │           ├── RoleId.php
│   │           ├── Status.php
│   │           └── UserId.php
│   │
│   ├── Infrastructure/           # 基础设施层
│   │   └── System/
│   │       ├── Authorization/    # 权限实现
│   │       │   ├── CasbinManager.php
│   │       │   └── DatabaseAdapter.php
│   │       │
│   │       ├── Persistence/      # 数据持久化
│   │       │   └── Models/       # Eloquent 模型
│   │       │
│   │       └── SystemServiceProvider.php
│   │
│   ├── Interfaces/               # 接口层
│   │   ├── Http/
│   │   │   ├── Controllers/Admin/    # 后台控制器
│   │   │   │   ├── AdminUserController.php
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── MenuController.php
│   │   │   │   ├── PermissionController.php
│   │   │   │   └── RoleController.php
│   │   │   │
│   │   │   ├── Requests/Admin/       # 请求验证类
│   │   │   │   ├── LoginRequest.php
│   │   │   │   ├── StoreAdminUserRequest.php
│   │   │   │   ├── UpdateAdminUserRequest.php
│   │   │   │   ├── StoreMenuRequest.php
│   │   │   │   ├── UpdateMenuRequest.php
│   │   │   │   ├── StorePermissionRequest.php
│   │   │   │   ├── UpdatePermissionRequest.php
│   │   │   │   ├── StoreRoleRequest.php
│   │   │   │   └── UpdateRoleRequest.php
│   │   │   │
│   │   │   └── Resources/Admin/      # 响应资源类
│   │   │       ├── AdminUserResource.php
│   │   │       ├── MenuResource.php
│   │   │       ├── PermissionResource.php
│   │   │       └── RoleResource.php
│   │   │
│   │   └── Console/                  # 命令行接口
│   │
│   └── Shared/                       # 共享组件
│       ├── Attributes/               # 自定义属性
│       │   └── Permission.php        # 权限注解
│       └── Enums/                    # 枚举类
│           └── PermissionType.php
│
├── config/                           # 配置文件
│   ├── casbin/                       # Casbin 配置
│   ├── casbin.php                    # Casbin 主配置
│   └── jwt.php                       # JWT 配置
│
├── database/                         # 数据库相关
│   ├── migrations/                   # 数据库迁移
│   └── seeders/                      # 数据填充
│
├── routes/                           # 路由定义
│   ├── api.php                       # API 路由
│   ├── console.php                   # 命令行路由
│   └── web.php                       # Web 路由
│
├── tests/                            # 测试代码
│   ├── Feature/                      # 功能测试
│   └── Unit/                         # 单元测试
│       ├── Domain/System/            # 领域层测试
│       ├── Shared/Attributes/        # 共享组件测试
│       └── ...
│
└── resources/                        # 前端资源
    ├── css/
    ├── js/
    └── views/
```

## 开发新功能流程

### 1. 分析业务需求
确定新功能属于哪个限界上下文（Bounded Context），例如：
- 系统管理 (System)
- 用户中心 (User)
- 订单管理 (Order)

### 2. 领域层开发 (Domain)

#### 2.1 创建实体 (Entity)
```php
// app/Domain/{Context}/Entities/NewEntity.php
namespace App\Domain\{Context}\Entities;

class NewEntity
{
    // 属性定义
    private string $name;
    
    // 构造函数
    public function __construct(string $name)
    {
        $this->setName($name);
    }
    
    // Getter/Setter 方法
    public function getName(): string
    {
        return $this->name;
    }
    
    private function setName(string $name): void
    {
        // 业务规则验证
        if (empty($name)) {
            throw new \InvalidArgumentException('名称不能为空');
        }
        $this->name = $name;
    }
}
```

#### 2.2 创建值对象 (ValueObject)
```php
// app/Domain/{Context}/ValueObjects/NewId.php
namespace App\Domain\{Context}\ValueObjects;

class NewId
{
    private int $value;
    
    public function __construct(int $value)
    {
        if ($value <= 0) {
            throw new \InvalidArgumentException('ID 必须大于0');
        }
        $this->value = $value;
    }
    
    public function getValue(): int
    {
        return $this->value;
    }
}
```

#### 2.3 定义仓储接口
```php
// app/Domain/{Context}/Repositories/NewEntityRepositoryInterface.php
namespace App\Domain\{Context}\Repositories;

use App\Domain\{Context}\Entities\NewEntity;

interface NewEntityRepositoryInterface
{
    public function findById(int $id): ?NewEntity;
    public function save(NewEntity $entity): void;
    public function delete(int $id): bool;
}
```

### 3. 基础设施层实现 (Infrastructure)

#### 3.1 创建 Eloquent 模型
```php
// app/Infrastructure/{Context}/Persistence/Models/NewEntityModel.php
namespace App\Infrastructure\{Context}\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

class NewEntityModel extends Model
{
    protected $table = 'new_entities';
    protected $fillable = ['name', 'status'];
}
```

#### 3.2 实现仓储
```php
// app/Infrastructure/{Context}/Persistence/Repositories/NewEntityRepository.php
namespace App\Infrastructure\{Context}\Persistence\Repositories;

use App\Domain\{Context}\Entities\NewEntity;
use App\Domain\{Context}\Repositories\NewEntityRepositoryInterface;
use App\Infrastructure\{Context}\Persistence\Models\NewEntityModel;

class NewEntityRepository implements NewEntityRepositoryInterface
{
    public function findById(int $id): ?NewEntity
    {
        $model = NewEntityModel::find($id);
        if (!$model) {
            return null;
        }
        
        return new NewEntity(
            $model->name,
            // ... 其他属性
        );
    }
    
    public function save(NewEntity $entity): void
    {
        // 实现保存逻辑
    }
    
    public function delete(int $id): bool
    {
        // 实现删除逻辑
    }
}
```

### 4. 应用层开发 (Application)

#### 4.1 创建应用服务
```php
// app/Application/{Context}/Services/NewEntityService.php
namespace App\Application\{Context}\Services;

use App\Domain\{Context}\Entities\NewEntity;
use App\Domain\{Context}\Repositories\NewEntityRepositoryInterface;

class NewEntityService
{
    public function __construct(
        private NewEntityRepositoryInterface $repository
    ) {}
    
    public function create(array $data): NewEntity
    {
        $entity = new NewEntity($data['name']);
        $this->repository->save($entity);
        return $entity;
    }
    
    public function findById(int $id): ?NewEntity
    {
        return $this->repository->findById($id);
    }
}
```

### 5. 接口层开发 (Interfaces)

#### 5.1 创建请求验证类
```php
// app/Interfaces/Http/Requests/{Context}/StoreNewEntityRequest.php
namespace App\Interfaces\Http\Requests\{Context};

use Illuminate\Foundation\Http\FormRequest;

class StoreNewEntityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // 或使用权限检查
    }
    
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            // ... 其他验证规则
        ];
    }
}
```

#### 5.2 创建响应资源类
```php
// app/Interfaces/Http/Resources/{Context}/NewEntityResource.php
namespace App\Interfaces\Http\Resources\{Context};

use App\Domain\{Context}\Entities\NewEntity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property NewEntity $resource
 */
class NewEntityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->getId()?->getValue(),
            'name' => $this->resource->getName(),
            // ... 其他字段
        ];
    }
}
```

#### 5.3 创建控制器
```php
// app/Interfaces/Http/Controllers/{Context}/NewEntityController.php
namespace App\Interfaces\Http\Controllers\{Context};

use App\Application\{Context}\Services\NewEntityService;
use App\Interfaces\Http\Requests\{Context}\StoreNewEntityRequest;
use App\Interfaces\Http\Resources\{Context}\NewEntityResource;
use App\Shared\Attributes\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewEntityController extends BaseController
{
    public function __construct(
        private NewEntityService $service
    ) {}
    
    #[Permission(code: '{context}:new_entity:list', name: '列表', menuCode: '{context}_new_entity')]
    public function index(Request $request): JsonResponse
    {
        // 实现列表逻辑
    }
    
    #[Permission(code: '{context}:new_entity:create', name: '创建', menuCode: '{context}_new_entity', type: 1)]
    public function store(StoreNewEntityRequest $request): JsonResponse
    {
        $entity = $this->service->create($request->validated());
        return $this->success(new NewEntityResource($entity), '创建成功');
    }
}
```

### 6. 路由注册
```php
// routes/api.php
use App\Interfaces\Http\Controllers\Context\NewEntityController;

Route::apiResource('new-entities', NewEntityController::class);
```

### 7. 添加权限注解扫描
```bash
php artisan permissions:scan
```

### 8. 编写测试
```php
// tests/Unit/Domain/{Context}/Entities/NewEntityTest.php
namespace Tests\Unit\Domain\{Context}\Entities;

use App\Domain\{Context}\Entities\NewEntity;
use PHPUnit\Framework\TestCase;

class NewEntityTest extends TestCase
{
    public function test_can_create_entity()
    {
        $entity = new NewEntity('测试名称');
        $this->assertEquals('测试名称', $entity->getName());
    }
    
    public function test_empty_name_throws_exception()
    {
        $this->expectException(\InvalidArgumentException::class);
        new NewEntity('');
    }
}
```

## 最佳实践

### ✅ 推荐做法

1. **控制器只做调度**
   - 不包含业务逻辑
   - 只负责验证请求和组装响应
   - 业务逻辑全部放在应用服务中

2. **验证逻辑外置**
   - 使用 `FormRequest` 类
   - 不在控制器中直接写验证规则

3. **响应格式统一**
   - 使用 `JsonResource` 类
   - 不在控制器中直接构造数组

4. **实体封装业务规则**
   - 在实体构造函数和 setter 中进行验证
   - 保证实体始终处于有效状态

5. **值对象不可变**
   - 值对象创建后不应被修改
   - 通过创建新实例来"修改"

### ❌ 避免的做法

1. 在控制器中写复杂业务逻辑
2. 在控制器中直接构造响应数组
3. 在控制器中直接写验证规则
4. 让实体处于无效状态
5. 修改已存在的值对象

## 环境配置

### 开发环境启动

```bash
# 安装依赖
composer install

# 复制环境配置
cp .env.example .env

# 生成应用密钥
php artisan key:generate

# 运行数据库迁移
php artisan migrate

# 填充基础数据
php artisan db:seed

# 扫描权限注解
php artisan permissions:scan

# 启动开发服务器
php artisan serve
```

### Docker 环境

```bash
# 构建镜像
docker-compose build

# 启动服务
docker-compose up -d

# 进入容器执行命令
docker exec -it php84-fpm bash
```

## API 接口规范

### 响应格式

成功响应：
```json
{
    "code": 200,
    "message": "操作成功",
    "data": {
        // 具体数据
    }
}
```

分页响应：
```json
{
    "code": 200,
    "message": "操作成功",
    "data": {
        "data": [...],
        "total": 100,
        "per_page": 15,
        "current_page": 1,
        "last_page": 7
    }
}
```

错误响应：
```json
{
    "code": 400,
    "message": "错误信息",
    "data": null
}
```

## 权限系统

基于 Casbin 的 RBAC 权限模型：

- **用户 (User)**: 系统使用者
- **角色 (Role)**: 用户组
- **权限 (Permission)**: 操作权限
- **菜单 (Menu)**: 功能菜单项

权限通过注解自动注册：
```php
#[Permission(code: 'system:user:list', name: '用户列表', menuCode: 'system_user')]
```

## 测试

运行测试：
```bash
# 运行所有测试
php artisan test

# 运行特定测试
php artisan test --filter=NewEntityTest

# 生成代码覆盖率报告
php artisan test --coverage
```

## 部署

### 生产环境部署步骤：

1. 设置环境变量
2. 安装生产依赖
3. 生成优化文件
4. 运行数据库迁移
5. 设置文件权限
6. 配置 Web 服务器

```bash
# 生产环境优化
composer install --no-dev --optimize-autoloader
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 贡献指南

1. Fork 项目
2. 创建功能分支 (`git checkout -b feature/AmazingFeature`)
3. 提交更改 (`git commit -m 'Add some AmazingFeature'`)
4. 推送到分支 (`git push origin feature/AmazingFeature`)
5. 开启 Pull Request

## 许可证

MIT License