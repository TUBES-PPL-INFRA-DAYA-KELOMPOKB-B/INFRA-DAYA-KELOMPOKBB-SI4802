<?php

namespace App\Http\Requests\Pimpinan;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSlaStandarRequest extends FormRequest
{
    private const MAX_RESPON_JAM = 720;

    private const MAX_SELESAI_JAM = 8760;

    /**
     * PBI-33 (PRD Bagian 5 & KF-33.5): Hanya Admin DSDABM yang berhak mengubah standar target SLA.
     */
    // Berfungsi untuk memastikan hanya Admin DSDABM yang diizinkan mengubah standar target waktu SLA (PBI-33)
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    // Berfungsi untuk menentukan aturan validasi input target respon (1-720 jam) dan selesai (1-8760 jam, >= respon) (PBI-33)
    public function rules(): array
    {
        if ($this->has('standar') && is_array($this->input('standar'))) {
            return array_merge(
                ['standar' => ['required', 'array', 'min:1']],
                $this->targetRules('standar.*.')
            );
        }

        return array_merge(
            ['kategori_id' => ['required', 'integer', 'exists:kategori_infrastruktur,id']],
            $this->targetRules('')
        );
    }

    /**
     * @return array<string, string>
     */
    // Berfungsi untuk menyediakan pesan error validasi berbahasa Indonesia saat input target SLA tidak valid (PBI-33)
    public function messages(): array
    {
        $base = [
            'standar.required' => 'Data standar target waktu wajib diisi.',
            'kategori_id.required' => 'Kategori infrastruktur wajib dipilih.',
            'kategori_id.exists' => 'Kategori infrastruktur tidak ditemukan.',
        ];

        return array_merge($base, $this->targetMessages('standar.*.'), $this->targetMessages(''));
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function targetRules(string $prefix): array
    {
        return [
            "{$prefix}target_respon_jam" => ['required', 'integer', 'min:1', 'max:'.self::MAX_RESPON_JAM],
            "{$prefix}target_selesai_jam" => [
                'required',
                'integer',
                'min:1',
                'max:'.self::MAX_SELESAI_JAM,
                "gte:{$prefix}target_respon_jam",
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function targetMessages(string $prefix): array
    {
        $responRules = $this->fieldMessages('Target respons', self::MAX_RESPON_JAM);
        $selesaiRules = $this->fieldMessages('Target penyelesaian', self::MAX_SELESAI_JAM);
        $selesaiRules['gte'] = 'Target penyelesaian harus lebih besar atau sama dengan target respons.';

        $messages = [];
        foreach (['target_respon_jam' => $responRules, 'target_selesai_jam' => $selesaiRules] as $field => $rules) {
            foreach ($rules as $rule => $text) {
                $messages["{$prefix}{$field}.{$rule}"] = $text;
            }
        }

        return $messages;
    }

    /**
     * @return array<string, string>
     */
    protected function fieldMessages(string $label, int $maxJam): array
    {
        return [
            'required' => "{$label} wajib diisi.",
            'integer' => "{$label} harus berupa bilangan bulat.",
            'min' => "{$label} minimal 1 jam.",
            'max' => "{$label} maksimal {$maxJam} jam.",
        ];
    }
}
