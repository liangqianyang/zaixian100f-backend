<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** 创建后台用户请求校验。 */
class StoreAdminUserRequest extends FormRequest
{
    /** 由路由权限中间件统一鉴权，此处放行。 */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 校验规则：用户名/密码必填，其余字段可空并带长度/类型约束。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'username' => 'required|string|max:50',
            'password' => 'required|string|min:6',
            'realname' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'phone' => 'nullable|string|max:20',
            'avatar' => 'nullable|string|max:255',
            'status' => 'nullable|integer|in:0,1',
            'role_ids' => 'nullable|array',
            'role_ids.*' => 'integer',
        ];
    }
}
