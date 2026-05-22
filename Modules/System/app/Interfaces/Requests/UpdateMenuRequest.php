<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => 'sometimes|required|string|max:50',
            'name' => 'sometimes|required|string|max:50',
            'parent_id' => 'nullable|integer',
            'type' => 'nullable|integer|in:1,2',
            'route_name' => 'nullable|string|max:100',
            'path' => 'nullable|string|max:255',
            'component' => 'nullable|string|max:255',
            'redirect' => 'nullable|string|max:255',
            'icon' => 'nullable|string|max:100',
            'right_icon' => 'nullable|string|max:100',
            'enter_transition' => 'nullable|string|max:50',
            'leave_transition' => 'nullable|string|max:50',
            'active_menu' => 'nullable|string|max:255',
            'is_show' => 'nullable|boolean',
            'show_parent' => 'nullable|boolean',
            'is_cache' => 'nullable|boolean',
            'is_tab' => 'nullable|boolean',
            'is_affix' => 'nullable|boolean',
            'iframe_url' => 'nullable|string|max:500',
            'iframe_loading' => 'nullable|boolean',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ];
    }
}
