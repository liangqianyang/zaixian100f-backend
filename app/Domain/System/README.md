# System 领域层说明

## 概述

System 领域负责后台管理系统的核心功能，包括用户认证、角色管理、菜单管理和权限控制。

## 目录结构

```
Domain/System/
├── Entities/              # 实体
│   ├── AdminUser.php      # 后台用户实体
│   ├── Role.php           # 角色实体
│   ├── Menu.php           # 菜单实体
│   └── Permission.php     # 权限实体
├── ValueObjects/          # 值对象
│   ├── UserId.php         # 用户ID值对象
│   ├── RoleId.php         # 角色ID值对象
│   ├── MenuId.php         # 菜单ID值对象
│   ├── PermissionId.php   # 权限ID值对象
│   ├── Email.php          # 邮箱值对象
│   ├── Phone.php          # 手机号值对象
│   ├── Password.php       # 密码值对象
│   └── Status.php         # 状态值对象
├── Repositories/          # 仓储接口
│   ├── AdminUserRepositoryInterface.php
│   ├── RoleRepositoryInterface.php
│   ├── MenuRepositoryInterface.php
│   └── PermissionRepositoryInterface.php
├── Services/              # 领域服务
│   └── AuthorizationService.php  # 授权服务
└── README.md              # 本文档
```

## 实体说明

### AdminUser (后台用户)
- 属性：id, username, password, realname, email, phone, avatar, status
- 行为：登录验证、密码修改、状态变更

### Role (角色)
- 属性：id, name, description, sort, status
- 行为：权限分配、状态变更

### Menu (菜单)
- 属性：id, parentId, code, name, path, component, icon, sort, type, status
- 行为：构建菜单树、状态变更

### Permission (权限)
- 属性：id, menuId, name, code, description, type, path, method, sort, status
- 行为：权限验证

## 值对象说明

值对象用于封装领域概念，确保数据的不可变性和有效性验证：

- **UserId/RoleId/MenuId/PermissionId**: 标识符值对象
- **Email**: 邮箱格式验证
- **Phone**: 手机号格式验证
- **Password**: 密码加密处理
- **Status**: 状态枚举（启用/禁用）

## 仓储接口

仓储接口定义了领域对象的持久化契约，具体实现在 Infrastructure 层：

- 基本 CRUD 操作
- 按条件查询
- 分页查询

## 领域服务

### AuthorizationService
负责权限验证的核心逻辑：
- 检查用户是否有某个权限
- 获取用户的所有权限
- 获取用户可访问的菜单

## 与 Casbin 的集成

本系统使用 Casbin 作为权限控制引擎：
- 角色-权限关系存储在 `role_permissions` 表
- Casbin 规则存储在 `casbin_rules` 表
- 通过 `AuthorizationService` 与 Casbin 交互
