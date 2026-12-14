<?php

namespace App\Http\Requests;

class KelurahanRequest extends WilayahRequest
{
    protected function wilayah(): string
    {
        return 'kelurahan';
    }

    public function rules(): array
    {
        return array_merge([
            'kecamatan_id' => [
                'required',
                'exists:kecamatan,id',
            ],
        ], $this->wilayahRules());
    }

    public function messages(): array
    {
        return array_merge([
            'kecamatan_id.required' => 'Pilihan kecamatan wajib dipilih.',
            'kecamatan_id.exists' => 'Kecamatan yang dipilih tidak valid.',
        ], $this->wilayahMessages());
    }
}
