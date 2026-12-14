<?php

namespace App\Http\Requests\Warga;

use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PenilaianRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isWarga();
    }

    /**
     * Sanitasi teks ulasan sebelum validasi untuk mencegah XSS / HTML injection (NFR-02).
     */
    protected function prepareForValidation(): void
    {
        $this->sanitizeFields(['ulasan']);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'ulasan' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Silakan pilih skor rating bintang (1 sampai 5).',
            'rating.integer' => 'Nilai rating harus berupa bilangan bulat.',
            'rating.between' => 'Nilai rating harus berada pada rentang 1 sampai 5 bintang.',
            'ulasan.required' => 'Ulasan tertulis wajib diisi.',
            'ulasan.string' => 'Format ulasan tidak valid.',
            'ulasan.max' => 'Ulasan tertulis maksimal 1000 karakter.',
        ];
    }
}

