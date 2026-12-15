<?php

namespace App\Support\Rekap;

use App\Models\Kelurahan;
use App\Models\LaporanKerusakan;
use App\Services\RekapService;
use Carbon\CarbonInterface;

/**
 * Transformer respons JSON untuk data laporan rekap periodik & kategori.
 * Memisahkan tanggung jawab transformasi model dan penyederhanaan relasi dari controller.
 */
class LaporanRekapTransformer
{
    private const WILAYAH_UNAVAILABLE_LABEL = 'Data wilayah tidak tersedia';

    public function toIndexRow(LaporanKerusakan $item): array
    {
        $kelurahan = $item->kelurahan;
        $kecamatan = $kelurahan?->kecamatan;
        $namaKelurahan = $kelurahan?->nama_kelurahan;
        $namaKecamatan = $kecamatan?->nama_kecamatan;

        return [
            'id' => $item->id,
            'nomor_tiket' => $item->nomor_tiket,
            'tanggal_laporan_wib' => $this->formatWibDisplay($item->created_at),
            'judul' => $item->judul,
            'kategori' => $item->kategori?->nama_kategori ?? 'Data kategori tidak tersedia',
            'kelurahan' => $namaKelurahan,
            'kecamatan' => $namaKecamatan,
            'wilayah' => $this->formatWilayah($kelurahan),
            'status' => $item->status,
            'prioritas' => $item->prioritas,
            'created_at' => $this->formatWibIso($item->created_at),
        ];
    }

    public function toCategoryDetailRow(LaporanKerusakan $item): array
    {
        return [
            'id' => $item->id,
            'nomor_tiket' => $item->nomor_tiket,
            'tanggal_laporan_wib' => $this->formatWibDisplay($item->created_at),
            'judul' => $item->judul,
            'wilayah' => $this->formatWilayah($item->kelurahan),
            'status' => $item->status,
            'created_at' => $this->formatWibIso($item->created_at),
        ];
    }

    public function toDetailData(LaporanKerusakan $laporan): array
    {
        $kelurahan = $laporan->kelurahan;
        $kecamatan = $kelurahan?->kecamatan;

        return [
            'id' => $laporan->id,
            'nomor_tiket' => $laporan->nomor_tiket,
            'judul' => $laporan->judul,
            'deskripsi_kondisi' => $laporan->deskripsi_kondisi,
            'status' => $laporan->status,
            'prioritas' => $laporan->prioritas,
            'kategori' => $laporan->kategori?->nama_kategori ?? 'Data kategori tidak tersedia',
            'kelurahan' => $kelurahan?->nama_kelurahan ?? self::WILAYAH_UNAVAILABLE_LABEL,
            'kecamatan' => $kecamatan?->nama_kecamatan ?? self::WILAYAH_UNAVAILABLE_LABEL,
            'latitude' => $laporan->latitude,
            'longitude' => $laporan->longitude,
            'alasan_penolakan' => $laporan->alasan_penolakan,
            'catatan_perbaikan' => $laporan->catatan_perbaikan,
            'created_at_wib' => $this->formatWibIso($laporan->created_at),
            'updated_at_wib' => $this->formatWibIso($laporan->updated_at),
            'selesai_at_wib' => $this->formatWibIso($laporan->selesai_at),
            'riwayat_status' => $this->transformRiwayatStatus($laporan),
        ];
    }

    /**
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    protected function transformRiwayatStatus(LaporanKerusakan $laporan)
    {
        return $laporan->riwayatStatus->map(function ($item): array {
            $actor = $item->user;

            return [
                'status' => $item->status,
                'keterangan' => $item->keterangan,
                'aktor_nama' => $actor?->name ?? 'Sistem',
                'aktor_role' => $actor?->role,
                'created_at_wib' => $this->formatWibIso($item->created_at),
            ];
        })->values();
    }

    public function formatWilayah(?Kelurahan $kelurahan): string
    {
        $namaKelurahan = $kelurahan?->nama_kelurahan;
        $namaKecamatan = $kelurahan?->kecamatan?->nama_kecamatan;

        if ($namaKelurahan && $namaKecamatan) {
            return "Kel. {$namaKelurahan}, Kec. {$namaKecamatan}";
        }

        if ($namaKelurahan) {
            return "Kel. {$namaKelurahan} (".self::WILAYAH_UNAVAILABLE_LABEL.')';
        }

        return self::WILAYAH_UNAVAILABLE_LABEL;
    }

    public function formatWibIso(?CarbonInterface $dateTime): ?string
    {
        return $dateTime?->copy()->setTimezone(RekapService::WIB_TIMEZONE)->toIso8601String();
    }

    public function formatWibDisplay(?CarbonInterface $dateTime): ?string
    {
        if ($dateTime === null) {
            return null;
        }

        return $dateTime->copy()->setTimezone(RekapService::WIB_TIMEZONE)->format('Y-m-d H:i:s').' WIB';
    }
}
