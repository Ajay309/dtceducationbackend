<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'q'             => ['nullable', 'string', 'max:100'],
            'category'      => ['nullable', 'string', 'max:150'],   // category slug
            'level'         => ['nullable', Rule::in(['beginner', 'intermediate', 'advanced', 'all'])],
            'language'      => ['nullable', 'string', 'max:50'],
            'price'         => ['nullable', Rule::in(['free', 'paid'])],
            'rating'        => ['nullable', 'numeric', 'min:0', 'max:5'],   // minimum rating
            'instructor_id' => ['nullable', 'integer'],
            'sort'          => ['nullable', Rule::in(['popular', 'newest', 'rating', 'price_low', 'price_high'])],
            'per_page'      => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}