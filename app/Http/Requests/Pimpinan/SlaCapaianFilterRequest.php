<?php

namespace App\Http\Requests\Pimpinan;

use Illuminate\Foundation\Http\FormRequest;

class SlaCapaianFilterRequest extends FormRequest
{
    /**
     * Sesuai PRD Bagian 5 (Hak Akses PBI-31): Admin DSDABM dan Pimpinan.
     */
    // Berfungsi untuk memastikan hanya Admin atau Pimpinan yang dapat mengakses filter Dashboard SLA (PBI-31 & PBI-32)
    public function authorize(): bool
    {
        return $this->user() !== null
            && ($this->user()->isAdmin() || $this->user()->isPimpinan());
    }

    /**
     * @return array<string, mixed>
     */
    // Berfungsi untuk memvalidasi filter periode SLA, tanggal kustom, pengurutan tabel terlambat, dan nomor halaman (PBI-31 & PBI-32)
    public function rules(): array
    {
        return [
            'periode' => ['nullable', 'string', 'in:7_hari,30_hari,bulan_ini,kustom'],
            'tanggal_mulai' => ['nullable', 'date', 'required_if:periode,kustom'],
            'tanggal_akhir' => ['nullable', 'date', 'required_if:periode,kustom', 'after_or_equal:tanggal_mulai'],
            'sort' => ['nullable', 'string', 'in:keterlambatan,tanggal_laporan,kategori'],
            'dir' => ['nullable', 'string', 'in:asc,desc'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    // Berfungsi untuk menyediakan pesan error validasi berbahasa Indonesia jika filter periode SLA tidak valid (PBI-31)
    public function messages(): array
    {
        return [
            'periode.in' => 'Pilihan periode tidak valid. Gunakan 7 hari terakhir, 30 hari terakhir, bulan ini, atau rentang kustom.',
            'tanggal_mulai.required_if' => 'Tanggal mulai wajib diisi untuk rentang tanggal kustom.',
            'tanggal_mulai.date' => 'Format tanggal mulai tidak valid.',
            'tanggal_akhir.required_if' => 'Tanggal akhir wajib diisi untuk rentang tanggal kustom.',
            'tanggal_akhir.date' => 'Format tanggal akhir tidak valid.',
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
        ];
    }
}
