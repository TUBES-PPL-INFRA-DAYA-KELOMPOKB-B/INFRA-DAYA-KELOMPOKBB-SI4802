<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;

class KomentarLaporanRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Sanitasi input komentar sebelum validasi untuk mencegah XSS / HTML injection (NFR-02).
     */
    protected function prepareForValidation(): void
    {
        $this->sanitizeFields(['isi_komentar']);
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

