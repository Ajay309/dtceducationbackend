<?php

namespace App\Http\Requests\Instructor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseRequest extends FormRequest
{
    public function authorize(): bool { return true; }   // access policy se control hota h

    public function rules(): array
    {
        $req = $this->isMethod('POST') ? 'required' : 'sometimes';
        $id = $this->route('course')?->id;

        return [
            'title'            => [$req, 'string', 'max:255'],
            'slug'             => ['nullable', 'string', 'max:255', Rule::unique('courses', 'slug')->ignore($id)],
            'category_id'      => [$req, 'exists:categories,id'],
            'subtitle'         => ['nullable', 'string', 'max:255'],
            'description'      => ['nullable', 'string'],
            'what_you_learn'   => ['nullable', 'array'],
            'what_you_learn.*' => ['string', 'max:255'],
            'requirements'     => ['nullable', 'array'],
            'requirements.*'   => ['string', 'max:255'],
            'level'            => ['sometimes', Rule::in(['beginner', 'intermediate', 'advanced', 'all'])],
            'language'         => ['sometimes', 'string', 'max:50'],
            'price'            => [$req, 'numeric', 'min:0', 'max:999999.99'],
            'discount_price'   => ['nullable', 'numeric', 'min:0'],
            // sirf admin ke liye kaam karega (controller me instructor ka ignore hota h)
            'instructor_id'    => ['nullable', Rule::exists('users', 'id')->whereIn('role', ['instructor', 'admin'])],
            'meta_title'       => ['nullable', 'string', 'max:70'],
'meta_description' => ['nullable', 'string', 'max:170'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            $price = $this->input('price', $this->route('course')?->price);
            $discount = $this->input('discount_price');

            if ($discount !== null && $price !== null && (float) $discount >= (float) $price) {
                $validator->errors()->add('discount_price', 'Discount price must be less than price.');
            }
        }];
    }
}