<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        // 'exists' jaanbujh kar nahi lagaya, taaki koi email check na kar sake
        return ['email' => ['required', 'email', 'max:255']];
    }
}