<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreInstructorRequest extends FormRequest
{
    public function authorize(): bool { return true; }   // admin access role middleware se control hota h

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone'    => ['nullable', 'string', 'max:20'],
            // Khali chhodo to instructor ko password set karne ka link email hota h
            'password' => ['nullable', 'string', 'min:8'],

            'headline' => ['nullable', 'string', 'max:255'],
            'bio'      => ['nullable', 'string', 'max:5000'],

            'social_links'            => ['nullable', 'array:website,linkedin,twitter,youtube'],
            'social_links.website'    => ['nullable', 'url', 'max:255'],
            'social_links.linkedin'   => ['nullable', 'url', 'max:255'],
            'social_links.twitter'    => ['nullable', 'url', 'max:255'],
            'social_links.youtube'    => ['nullable', 'url', 'max:255'],
        ];
    }
}