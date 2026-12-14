<?php

namespace App\Http\Requests\Pimpinan;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSlaStandarRequest extends FormRequest
{
    /**
     * PBI-33 (PRD Bagian 5 & KF-33.5): Hanya Admin DSDABM yang berhak mengubah standar target SLA.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if ($this->has('standar') && is_array($this->input('standar'))) {
            return [
                'standar' => ['required', 'array', 'min:1'],
                'standar.*.target_respon_jam' => ['required', 'integer', 'min:1', 'max:720'],
                'standar.*.target_selesai_jam' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:8760',
                    'gte:standar.*.target_respon_jam',
                ],
            ];
        }

        return [
            'kategori_id' => ['required', 'integer', 'exists:kategori_infrastruktur,id'],
            'target_respon_jam' => ['required', 'integer', 'min:1', 'max:720'],
            'target_selesai_jam' => [
                'required',
                'integer',
                'min:1',
                'max:8760',
                'gte:target_respon_jam',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'standar.required' => 'Data standar target waktu wajib diisi.',
            'standar.*.target_respon_jam.required' => 'Target respons wajib diisi.',
            'standar.*.target_respon_jam.integer' => 'Target respons harus berupa bilangan bulat.',
            'standar.*.target_respon_jam.min' => 'Target respons minimal 1 jam.',
            'standar.*.target_respon_jam.max' => 'Target respons maksimal 720 jam.',
            'standar.*.target_selesai_jam.required' => 'Target penyelesaian wajib diisi.',
            'standar.*.target_selesai_jam.integer' => 'Target penyelesaian harus berupa bilangan bulat.',
            'standar.*.target_selesai_jam.min' => 'Target penyelesaian minimal 1 jam.',
            'standar.*.target_selesai_jam.max' => 'Target penyelesaian maksimal 8760 jam.',
            'standar.*.target_selesai_jam.gte' => 'Target penyelesaian harus lebih besar atau sama dengan target respons.',
            'kategori_id.required' => 'Kategori infrastruktur wajib dipilih.',
            'kategori_id.exists' => 'Kategori infrastruktur tidak ditemukan.',
            'target_respon_jam.required' => 'Target respons wajib diisi.',
            'target_respon_jam.integer' => 'Target respons harus berupa bilangan bulat.',
            'target_respon_jam.min' => 'Target respons minimal 1 jam.',
            'target_respon_jam.max' => 'Target respons maksimal 720 jam.',
            'target_selesai_jam.required' => 'Target penyelesaian wajib diisi.',
            'target_selesai_jam.integer' => 'Target penyelesaian harus berupa bilangan bulat.',
            'target_selesai_jam.min' => 'Target penyelesaian minimal 1 jam.',
            'target_selesai_jam.max' => 'Target penyelesaian maksimal 8760 jam.',
            'target_selesai_jam.gte' => 'Target penyelesaian harus lebih besar atau sama dengan target respons.',
        ];
    }
}

