<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** 创建角色请求校验。 */
class StoreRoleRequest extends FormRequest
{
    /** 由路由权限中间件统一鉴权，此处放行。 */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 校验规则：名称必填，其余字段可空并带长度/类型约束。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:50',
            'description' => 'nullable|string|max:200',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
            'permission_ids' => 'nullable|array',
            'permission_ids.*' => 'integer',
        ];
    }
}
