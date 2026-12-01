<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    // price/amount ka koi field jaan-boojh ke nahi, bheja bhi to ignore hoga
    public function rules(): array
    {
        return [
            'course_id'   => ['nullable', 'integer', 'exists:courses,id'],   // Buy Now; khali = poora cart
            'coupon_code' => ['nullable', 'string', 'max:50'],               // khali = koi coupon nahi
        ];
    }
}