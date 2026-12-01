<?php

namespace App\Http\Requests\Instructor;

use Illuminate\Foundation\Http\FormRequest;

class LessonRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    // video_id / video_status yaha se set nahi hote, wo Bunny flow (Step 4) se aayenge
    public function rules(): array
    {
        return [
            'title'           => [$this->isMethod('POST') ? 'required' : 'sometimes', 'string', 'max:255'],
            'description'     => ['nullable', 'string'],
            'is_free_preview' => ['sometimes', 'boolean'],
            'position'        => ['sometimes', 'integer', 'min:0'],
        ];
    }
}