<?php

declare(strict_types=1);

namespace Modules\Common\Interfaces\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreConfigRequest extends FormRequest
{
    /** 新建配置无需额外授权（权限由控制器上的 #[Permission] 控制）。 */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 新建校验规则：env/group/key 为必填且需符合标识符格式。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'env' => ['required', 'integer', 'in:0,1,2,3'],
            'group' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/'],
            'key' => ['required', 'string', 'max:128', 'regex:/^[a-z0-9_.]+$/'],
            'value' => ['nullable', 'string'],
            'is_secret' => ['boolean'],
            'type' => ['integer', 'in:1,2,3,4'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
