<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Schemas;

use OpenApi\Attributes as OA;

/**
 * 后台用户数据模型
 */
#[OA\Schema(
    schema: 'AdminUser',
    title: '后台用户',
    description: '后台用户实体模型',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1, description: '用户ID'),
        new OA\Property(property: 'username', type: 'string', example: 'admin', description: '用户名'),
        new OA\Property(property: 'realname', type: 'string', example: '管理员', description: '真实姓名'),
        new OA\Property(property: 'email', type: 'string', example: 'admin@example.com', description: '邮箱'),
        new OA\Property(property: 'phone', type: 'string', example: '13800138000', description: '手机号'),
        new OA\Property(property: 'avatar', type: 'string', example: '', description: '头像'),
        new OA\Property(property: 'status', type: 'integer', example: 1, description: '状态 1启用 0禁用'),
        new OA\Property(property: 'role_ids', type: 'array', items: new OA\Items(type: 'integer'), example: [1, 2], description: '角色ID列表'),
        new OA\Property(property: 'created_at', type: 'string', example: '2026-01-30 12:00:00', description: '创建时间'),
        new OA\Property(property: 'updated_at', type: 'string', example: '2026-01-30 12:00:00', description: '更新时间'),
    ],
    type: 'object'
)]
class AdminUserSchema
{
}
