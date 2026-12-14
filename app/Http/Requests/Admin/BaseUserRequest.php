<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

abstract class BaseUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    protected function commonRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'in:admin,petugas,pimpinan,warga'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }

    protected function commonMessages(): array
    {
        $fieldRules = [
            'name' => ['required' => 'Nama lengkap wajib diisi.', 'max' => 'Nama lengkap maksimal 100 karakter.'],
            'email' => ['required' => 'Alamat email wajib diisi.', 'email' => 'Format email tidak valid.'],
            'role' => ['required' => 'Role pengguna wajib dipilih.', 'in' => 'Role yang dipilih tidak valid.'],
            'password' => ['min' => 'Password minimal 8 karakter.', 'confirmed' => 'Konfirmasi password tidak cocok.'],
            'avatar' => [
                'image' => 'File avatar harus berupa gambar.',
                'mimes' => 'Format avatar hanya mendukung JPG, JPEG, dan PNG.',
                'max' => 'Ukuran avatar maksimal 5MB.',
            ],
        ];

        $messages = [];
        foreach ($fieldRules as $field => $rules) {
            foreach ($rules as $rule => $text) {
                $messages["{$field}.{$rule}"] = $text;
            }
        }

        return $messages;
    }
}
