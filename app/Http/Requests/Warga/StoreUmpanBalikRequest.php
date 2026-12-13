<?php

namespace App\Http\Requests\Warga;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreUmpanBalikRequest extends FormRequest
{
    /**
     * Tentukan otorisasi permohonan.
     */
    public function authorize(): bool
    {
        $laporan = $this->route('laporan');

        return $this->user() !== null
            && $this->user()->role === 'warga'
            && $laporan !== null
            && (int) $laporan->warga_id === (int) $this->user()->id;
    }

    protected function prepareForValidation(): void
    {
        $skor = $this->input('skor_rating', $this->input('rating'));
        $rawUlasan = $this->input('ulasan', $this->input('komentar'));
        $cleanUlasan = $rawUlasan !== null ? trim(strip_tags((string) $rawUlasan)) : null;

        $this->merge([
            'skor_rating' => $skor,
            'ulasan' => $cleanUlasan === '' ? null : $cleanUlasan,
        ]);
    }

    public function rules(): array
    {
        return [
            'skor_rating' => ['required', 'integer', 'between:1,5'],
            'ulasan' => ['nullable', 'string', 'max:1000'],
            'kecepatan_penanganan' => ['nullable', 'integer', 'between:1,5'],
            'kualitas_perbaikan' => ['nullable', 'integer', 'between:1,5'],
        ];
    }

    public function messages(): array
    {
        return [
            'skor_rating.required' => 'Skor rating wajib diisi',
            'skor_rating.integer' => 'Nilai rating harus berupa bilangan bulat.',
            'skor_rating.between' => 'Rating kepuasan harus bernilai antara 1 sampai 5 bintang.',
            'ulasan.max' => 'Ulasan saran maksimal 1000 karakter.',
            'kecepatan_penanganan.between' => 'Nilai kecepatan penanganan harus antara 1 sampai 5 bintang.',
            'kualitas_perbaikan.between' => 'Nilai kualitas perbaikan harus antara 1 sampai 5 bintang.',
        ];
    }
}
