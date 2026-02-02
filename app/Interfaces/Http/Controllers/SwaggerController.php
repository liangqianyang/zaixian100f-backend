<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Controllers;

use OpenApi\Attributes as OA;

/**
 * Swagger API 文档基础配置
 */
#[OA\Info(
    version: '1.0.0',
    title: '计算中台 RBAC 权限管理系统 API',
    description: '基于 Laravel 11 + DDD 架构的 RBAC 权限管理系统 API 文档',
    contact: new OA\Contact(
        name: 'API Support',
        email: 'support@example.com'
    ),
)]
#[OA\Server(
    url: 'http://localhost',
    description: '本地开发环境'
)]
#[OA\SecurityScheme(
    securityScheme: 'BearerAuth',
    type: 'http',
    name: 'Authorization',
    in: 'header',
    bearerFormat: 'JWT',
    scheme: 'bearer'
)]
#[OA\Tag(
    name: '认证管理',
    description: '用户登录、登出、Token 刷新等认证相关接口'
)]
#[OA\Tag(
    name: '用户管理',
    description: '后台用户的增删改查操作'
)]
#[OA\Tag(
    name: '角色管理',
    description: '角色的增删改查及权限分配'
)]
#[OA\Tag(
    name: '菜单管理',
    description: '菜单的增删改查操作'
)]
#[OA\Tag(
    name: '权限管理',
    description: '权限的查询及扫描功能'
)]
class SwaggerController
{
}
