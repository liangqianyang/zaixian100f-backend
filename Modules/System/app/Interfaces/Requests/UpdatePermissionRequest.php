<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** 更新权限请求校验（必填字段加 sometimes，支持部分更新）。 */
class UpdatePermissionRequest extends FormRequest
{
    /** 由路由权限中间件统一鉴权，此处放行。 */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 校验规则：名称/编码 sometimes 必填，其余字段可空。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:50',
            'code' => 'sometimes|required|string|max:100',
            'menu_id' => 'nullable|integer',
            'description' => 'nullable|string|max:200',
            'type' => 'nullable|integer|in:1,2',
            'path' => 'nullable|string|max:255',
            'method' => 'nullable|string|max:20',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ];
    }
}
