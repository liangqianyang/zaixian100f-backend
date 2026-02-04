<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StorePermissionRequest extends FormRequest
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
            'name' => 'required|string|max:50',
            'code' => 'required|string|max:100',
            'menu_id' => 'nullable|integer',
            'description' => 'nullable|string|max:200',
            'type' => 'nullable|integer|in:1,2',
            'path' => 'nullable|string|max:200',
            'method' => 'nullable|string|max:10',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ];
    }
}
