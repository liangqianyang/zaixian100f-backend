<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** 登录请求校验。 */
class LoginRequest extends FormRequest
{
    /** 登录接口无需鉴权。 */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 校验规则：用户名与密码均为必填字符串。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'username' => 'required|string',
            'password' => 'required|string',
        ];
    }
}
