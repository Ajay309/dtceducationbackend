<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class ReviewRequest extends FormRequest
{
    public function authorize(): bool { return true; }   // access controller/policy me check hota h

    public function rules(): array
    {
        return [
            'rating'  => [$this->isMethod('POST') ? 'required' : 'sometimes', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }
}