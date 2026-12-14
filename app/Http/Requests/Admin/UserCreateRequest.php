<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rules\Password;

class UserCreateRequest extends BaseUserRequest
{
    public function rules(): array
    {
        return [
            ...$this->commonRules(),
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return [
            ...$this->commonMessages(),
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
        ];
    }
}
