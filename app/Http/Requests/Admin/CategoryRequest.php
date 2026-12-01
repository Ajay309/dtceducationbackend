<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool { return true; }   // access role middleware se control hota h

    public function rules(): array
    {
        $id = $this->route('category')?->id;

        return [
            'name'      => ['required', 'string', 'max:150'],
            'slug'      => ['nullable', 'string', 'max:150', Rule::unique('categories', 'slug')->ignore($id)],
            'parent_id' => ['nullable', 'exists:categories,id', Rule::notIn([$id ?? 0])],  // khud ka parent nahi
            'icon'      => ['nullable', 'string', 'max:255'],
            'position'  => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'meta_title'       => ['nullable', 'string', 'max:70'],
'meta_description' => ['nullable', 'string', 'max:170'],
        ];
    }
}