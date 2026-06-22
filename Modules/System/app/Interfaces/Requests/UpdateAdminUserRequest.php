<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** 更新后台用户请求校验（用户名不可改，故不出现）。 */
class UpdateAdminUserRequest extends FormRequest
{
    /** 由路由权限中间件统一鉴权，此处放行。 */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 校验规则：所有字段可空，密码带最小长度约束。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'realname' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'phone' => 'nullable|string|max:20',
            'avatar' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:6',
            'status' => 'nullable|integer|in:0,1',
            'role_ids' => 'nullable|array',
            'role_ids.*' => 'integer',
        ];
    }
}
