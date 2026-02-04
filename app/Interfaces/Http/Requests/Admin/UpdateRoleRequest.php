<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRoleRequest extends FormRequest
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
            'name' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:200',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
            'permission_ids' => 'nullable|array',
        ];
    }
}
