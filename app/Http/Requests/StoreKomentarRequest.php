<?php

namespace App\Http\Requests;

use App\Models\Komentar;
use App\Models\LaporanKerusakan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreKomentarRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var LaporanKerusakan|null $laporan */
        $laporan = $this->route('laporan');
        $user = $this->user();

        if (! $user || ! $laporan instanceof LaporanKerusakan) {
            return false;
        }

        return Gate::forUser($user)->allows('createForLaporan', [Komentar::class, $laporan]);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('isi_komentar')) {
            $this->merge([
                'isi_komentar' => trim((string) $this->input('isi_komentar')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'isi_komentar' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'isi_komentar.required' => 'Komentar tidak boleh kosong.',
            'isi_komentar.max' => 'Komentar maksimal 2000 karakter.',
        ];
    }
}
