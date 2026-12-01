<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class ProgressRequest extends FormRequest
{
    public function authorize(): bool { return true; }   // access controller me enrollment se check hota h

    public function rules(): array
    {
        return [
            'watched_seconds' => ['required', 'integer', 'min:0', 'max:86400'],
            'completed'       => ['nullable', 'boolean'],   // true = mark complete, false = unmark
        ];
    }
}