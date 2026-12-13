<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class KomentarLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Sanitasi input komentar sebelum validasi untuk mencegah XSS / HTML injection (NFR-02).
     */
    protected function prepareForValidation(): void
    {
        $raw = (string) $this->input('isi_komentar', '');
        $cleaned = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $raw) ?? '';
        $cleaned = trim(strip_tags($cleaned));

        $this->merge([
            'isi_komentar' => $cleaned,
        ]);
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'isi_komentar' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'isi_komentar.required' => 'Isi komentar tidak boleh kosong.',
            'isi_komentar.string' => 'Format komentar tidak valid.',
            'isi_komentar.max' => 'Komentar maksimal 2000 karakter.',
        ];
    }
}

