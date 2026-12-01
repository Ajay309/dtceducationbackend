<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        // Code hamesha capital letters me
        if ($this->has('code')) {
            $this->merge(['code' => Str::upper(trim((string) $this->input('code')))]);
        }
    }

    public function rules(): array
    {
        $coupon = $this->route('coupon');                       // update par model, create par null
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';
        $type = $this->input('type', $coupon?->type);

        return [
            'code'             => [$required, 'string', 'min:3', 'max:30', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($coupon)],
            'description'      => ['nullable', 'string', 'max:255'],
            'type'             => [$required, 'in:percent,fixed'],
            'value'            => [$required, 'numeric', 'gt:0', $type === 'percent' ? 'max:100' : 'max:1000000'],
            'max_discount'     => ['nullable', 'numeric', 'gt:0'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'starts_at'        => ['nullable', 'date'],
            'expires_at'       => ['nullable', 'date', Rule::when($this->filled('starts_at'), ['after:starts_at'])],
            'usage_limit'      => ['nullable', 'integer', 'min:1'],
            'per_user_limit'   => [$required, 'integer', 'min:1'],
            'is_active'        => [$required, 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex'        => 'Use only capital letters, numbers, hyphen and underscore.',
            'code.unique'       => 'This coupon code already exists.',
            'value.max'         => $this->input('type') === 'percent' ? 'A percent coupon cannot be more than 100.' : 'This value is too large.',
            'expires_at.after'  => 'The expiry must be after the start date.',
        ];
    }
}