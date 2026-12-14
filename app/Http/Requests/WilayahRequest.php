<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

abstract class WilayahRequest extends AdminRequest
{
    abstract protected function wilayah(): string;

    public function rules(): array
    {
        return $this->wilayahRules();
    }

    public function messages(): array
    {
        return $this->wilayahMessages();
    }

    protected function wilayahRules(): array
    {
        $wilayah = $this->wilayah();
        $id = $this->route($wilayah)?->id ?? $this->route($wilayah);

        return [
            "kode_{$wilayah}" => [
                'required',
                'string',
                'max:10',
                Rule::unique($wilayah, "kode_{$wilayah}")->ignore($id),
            ],
            "nama_{$wilayah}" => [
                'required',
                'string',
                'max:100',
            ],
        ];
    }

    protected function wilayahMessages(): array
    {
        $wilayah = $this->wilayah();

        return [
            "kode_{$wilayah}.required" => "Kode {$wilayah} wajib diisi.",
            "kode_{$wilayah}.unique" => "Kode {$wilayah} tersebut sudah terdaftar.",
            "kode_{$wilayah}.max" => "Kode {$wilayah} maksimal 10 karakter.",
            "nama_{$wilayah}.required" => "Nama {$wilayah} wajib diisi.",
            "nama_{$wilayah}.max" => "Nama {$wilayah} maksimal 100 karakter.",
        ];
    }
}
