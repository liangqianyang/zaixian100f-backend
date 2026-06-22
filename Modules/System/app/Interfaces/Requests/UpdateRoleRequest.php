<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** 更新角色请求校验（名称加 sometimes，支持部分更新）。 */
class UpdateRoleRequest extends FormRequest
{
    /** 由路由权限中间件统一鉴权，此处放行。 */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 校验规则：名称 sometimes 必填，其余字段可空。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:50',
            'description' => 'nullable|string|max:200',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
            'permission_ids' => 'nullable|array',
            'permission_ids.*' => 'integer',
        ];
    }
}
