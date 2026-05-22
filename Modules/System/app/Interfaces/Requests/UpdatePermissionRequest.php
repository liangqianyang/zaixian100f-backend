<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePermissionRequest extends FormRequest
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
