<?php

declare(strict_types=1);

namespace Modules\Common\Interfaces\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateConfigRequest extends FormRequest
{
    /** 更新配置无需额外授权（权限由控制器上的 #[Permission] 控制）。 */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * env/group/key 不允许修改（改了会破坏唯一键与缓存语义，需删除重建）。
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'value' => ['nullable', 'string'],
            'is_secret' => ['nullable', 'boolean'],
            'type' => ['nullable', 'integer', 'in:1,2,3,4'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
