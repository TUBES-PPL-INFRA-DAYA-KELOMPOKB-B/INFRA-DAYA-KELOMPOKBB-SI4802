<?php

namespace App\Services;

use App\Models\KategoriInfrastruktur;
use App\Models\LaporanKerusakan;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SkorPrioritasService
{
    public const STATUS_VALID = 'valid';

    public const STATUS_BELUM_DIHITUNG = 'belum_dihitung';

    public const STATUS_KONFIGURASI_TIDAK_LENGKAP = 'konfigurasi_belum_lengkap';

    public const STATUS_DATA_TIDAK_LENGKAP = 'data_tidak_lengkap';

    /**
     * Memvalidasi konfigurasi formula dan bobot prioritas (AC-42-06).
     *
     * @return array{valid: bool, reason: string|null, active_factors: array<string, array<string, mixed>>, total_weight: float}
     */
    public function validasiKonfigurasi(): array
    {
        $config = config('infradaya.skor_prioritas', []);

        if (empty($config) || ! ($config['formula_configured'] ?? false)) {
            return [
                'valid' => false,
                'reason' => 'Konfigurasi formula dan bobot prioritas belum ditetapkan atau dinonaktifkan.',
                'active_factors' => [],
                'total_weight' => 0.0,
            ];
        }

        $factors = $config['factors'] ?? [];
        if (! is_array($factors) || empty($factors)) {
            return [
                'valid' => false,
                'reason' => 'Daftar faktor perhitungan prioritas belum dikonfigurasi.',
                'active_factors' => [],
                'total_weight' => 0.0,
            ];
        }

        $activeFactors = [];
        $totalWeight = 0.0;

        foreach ($factors as $key => $settings) {
            if (! is_array($settings) || ! ($settings['enabled'] ?? false)) {
                continue;
            }

            // Faktor lokasi dan duplikat tidak boleh digunakan tanpa aturan resmi yang disetujui (Guardrail #15 & #16)
            if (in_array($key, ['lokasi', 'duplikat'], true) && empty($settings['approved_rule'])) {
                return [
                    'valid' => false,
                    'reason' => "Faktor '{$key}' diaktifkan tanpa aturan resmi yang disetujui.",
                    'active_factors' => [],
                    'total_weight' => 0.0,
                ];
            }

            $weight = $settings['weight'] ?? null;
            if (! is_numeric($weight) || (float) $weight <= 0.0) {
                return [
                    'valid' => false,
                    'reason' => "Bobot untuk faktor aktif '{$key}' harus bernilai numerik lebih dari 0.",
                    'active_factors' => [],
                    'total_weight' => 0.0,
                ];
            }

            if ($key === 'kategori_bobot' && (! is_numeric($settings['max_value'] ?? null) || (float) $settings['max_value'] <= 0)) {
                return [
                    'valid' => false,
                    'reason' => 'Parameter max_value bobot kategori tidak valid.',
                    'active_factors' => [],
                    'total_weight' => 0.0,
                ];
            }

            if ($key === 'upvote' && (! is_numeric($settings['cap'] ?? null) || (float) $settings['cap'] <= 0)) {
                return [
                    'valid' => false,
                    'reason' => 'Parameter cap normalisasi upvote tidak valid.',
                    'active_factors' => [],
                    'total_weight' => 0.0,
                ];
            }

            if ($key === 'usia_laporan' && (! is_numeric($settings['cap_days'] ?? null) || (float) $settings['cap_days'] <= 0)) {
                return [
                    'valid' => false,
                    'reason' => 'Parameter cap_days normalisasi usia laporan tidak valid.',
                    'active_factors' => [],
                    'total_weight' => 0.0,
                ];
            }

            $activeFactors[$key] = $settings;
            $totalWeight += (float) $weight;
        }

        if (empty($activeFactors)) {
            return [
                'valid' => false,
                'reason' => 'Tidak ada faktor perhitungan prioritas yang diaktifkan.',
                'active_factors' => [],
                'total_weight' => 0.0,
            ];
        }

        if (abs($totalWeight - 1.0) > 0.001) {
            return [
                'valid' => false,
                'reason' => 'Total bobot faktor aktif harus berjumlah 1.00 (saat ini: '.number_format($totalWeight, 2).').',
                'active_factors' => [],
                'total_weight' => round($totalWeight, 4),
            ];
        }

        return [
            'valid' => true,
            'reason' => null,
            'active_factors' => $activeFactors,
            'total_weight' => round($totalWeight, 4),
        ];
    }

    /**
     * Menghitung skor prioritas laporan secara murni (pure calculation) tanpa menulis ke database (AC-42-01 s/d AC-42-06).
     *
     * Formula:
     * Skor Prioritas = Σ (Bobot_Faktor_i × Nilai_Normalisasi_Faktor_i)
     * di mana Nilai_Normalisasi_Faktor_i berada pada skala 0.00 s/d 100.00.
     *
     * @return array{status: string, skor: float|null, rincian: array<string, mixed>}
     */
    public function hitungSkor(LaporanKerusakan $laporan, ?CarbonInterface $referenceTime = null): array
    {
        $configCheck = $this->validasiKonfigurasi();
        if (! $configCheck['valid']) {
            return [
                'status' => self::STATUS_KONFIGURASI_TIDAK_LENGKAP,
                'skor' => null,
                'rincian' => [
                    'reason' => $configCheck['reason'],
                    'is_provisional' => (bool) config('infradaya.skor_prioritas.is_provisional', true),
                ],
            ];
        }

        $now = $referenceTime ?? now();
        $activeFactors = $configCheck['active_factors'];
        $breakdown = [];
        $totalScore = 0.0;

        // Pastikan relasi kategori & upvotes count tersedia
        $laporan->loadMissing('kategori');
        $upvotesCount = $laporan->upvotes_count ?? ($laporan->exists ? $laporan->upvotes()->count() : 0);

        foreach ($activeFactors as $key => $settings) {
            $weight = (float) $settings['weight'];
            $label = (string) ($settings['label'] ?? $key);

            if ($key === 'kategori_bobot') {
                $bobot = $laporan->kategori?->bobot_prioritas;
                $maxValue = (float) ($settings['max_value'] ?? 4);

                if ($bobot === null || ! is_numeric($bobot) || (int) $bobot < 1 || (int) $bobot > (int) $maxValue) {
                    return [
                        'status' => self::STATUS_DATA_TIDAK_LENGKAP,
                        'skor' => null,
                        'rincian' => [
                            'reason' => 'Bobot prioritas kategori infrastruktur tidak tersedia atau berada di luar rentang valid (1-'.(int) $maxValue.').',
                            'missing_factor' => $key,
                        ],
                    ];
                }

                $normalized = min(100.0, max(0.0, ((float) $bobot / $maxValue) * 100.0));
                $contribution = $normalized * $weight;
                $totalScore += $contribution;

                $breakdown[$key] = [
                    'label' => $label,
                    'raw_value' => (int) $bobot,
                    'raw_display' => "{$bobot} / ".(int) $maxValue.' ('.($laporan->kategori->nama_kategori ?? '-').')',
                    'normalized' => round($normalized, 2),
                    'weight' => $weight,
                    'contribution' => round($contribution, 2),
                ];
            } elseif ($key === 'upvote') {
                $cap = (float) ($settings['cap'] ?? 20);
                if (! is_numeric($upvotesCount) || (int) $upvotesCount < 0) {
                    return [
                        'status' => self::STATUS_DATA_TIDAK_LENGKAP,
                        'skor' => null,
                        'rincian' => [
                            'reason' => 'Nilai jumlah upvote laporan tidak valid.',
                            'missing_factor' => $key,
                        ],
                    ];
                }

                $count = (int) $upvotesCount;
                $normalized = min(100.0, max(0.0, ($count / $cap) * 100.0));
                $contribution = $normalized * $weight;
                $totalScore += $contribution;

                $breakdown[$key] = [
                    'label' => $label,
                    'raw_value' => $count,
                    'raw_display' => "{$count} dukungan (batas normalisasi {$cap})",
                    'normalized' => round($normalized, 2),
                    'weight' => $weight,
                    'contribution' => round($contribution, 2),
                ];
            } elseif ($key === 'usia_laporan') {
                $createdAt = $laporan->created_at;
                if (! $createdAt instanceof CarbonInterface) {
                    return [
                        'status' => self::STATUS_DATA_TIDAK_LENGKAP,
                        'skor' => null,
                        'rincian' => [
                            'reason' => 'Tanggal pembuatan laporan (created_at) tidak tersedia untuk menghitung usia laporan.',
                            'missing_factor' => $key,
                        ],
                    ];
                }

                $capDays = (float) ($settings['cap_days'] ?? 30);
                $ageDays = $createdAt->lte($now)
                    ? ($createdAt->diffInSeconds($now) / 86400.0)
                    : 0.0;

                $normalized = min(100.0, max(0.0, ($ageDays / $capDays) * 100.0));
                $contribution = $normalized * $weight;
                $totalScore += $contribution;

                $breakdown[$key] = [
                    'label' => $label,
                    'raw_value' => round($ageDays, 2),
                    'raw_display' => number_format($ageDays, 1).' hari (batas normalisasi '.(int) $capDays.' hari)',
                    'normalized' => round($normalized, 2),
                    'weight' => $weight,
                    'contribution' => round($contribution, 2),
                ];
            } elseif ($key === 'tingkat_keparahan') {
                $rawKeparahan = $laporan->getAttribute('tingkat_keparahan') ?? $laporan->kategori?->tingkat_keparahan_default;
                $maxValue = (float) ($settings['max_value'] ?? 4);
                $numericKeparahan = is_numeric($rawKeparahan)
                    ? (int) $rawKeparahan
                    : (KategoriInfrastruktur::TINGKAT_KEPARAHAN[strtolower((string) $rawKeparahan)] ?? null);

                if ($numericKeparahan === null || $numericKeparahan < 1 || $numericKeparahan > (int) $maxValue) {
                    return [
                        'status' => self::STATUS_DATA_TIDAK_LENGKAP,
                        'skor' => null,
                        'rincian' => [
                            'reason' => 'Nilai tingkat keparahan tidak tersedia atau tidak valid.',
                            'missing_factor' => $key,
                        ],
                    ];
                }

                $normalized = min(100.0, max(0.0, ($numericKeparahan / $maxValue) * 100.0));
                $contribution = $normalized * $weight;
                $totalScore += $contribution;

                $breakdown[$key] = [
                    'label' => $label,
                    'raw_value' => $numericKeparahan,
                    'raw_display' => ucfirst((string) $rawKeparahan)." ({$numericKeparahan}/".(int) $maxValue.')',
                    'normalized' => round($normalized, 2),
                    'weight' => $weight,
                    'contribution' => round($contribution, 2),
                ];
            }
        }

        return [
            'status' => self::STATUS_VALID,
            'skor' => round(min(100.0, max(0.0, $totalScore)), 2),
            'rincian' => [
                'is_provisional' => (bool) config('infradaya.skor_prioritas.is_provisional', true),
                'total_weight' => $configCheck['total_weight'],
                'factors' => $breakdown,
                'calculated_at' => $now->toIso8601String(),
            ],
        ];
    }

    /**
     * Menghitung dan menyimpan skor prioritas ke tabel laporan_kerusakan.
     * Menjaga skor valid sebelumnya agar tidak tertimpa apabila terjadi kegagalan tak terduga (AC-42-06).
     * Tidak pernah mengubah kolom `prioritas` resmi yang menjadi wewenang Admin DSDABM (AC-42-07).
     */
    public function hitungDanSimpan(LaporanKerusakan $laporan, ?CarbonInterface $referenceTime = null): LaporanKerusakan
    {
        $hadValidScore = $laporan->skor_prioritas_status === self::STATUS_VALID && $laporan->skor_prioritas !== null;

        try {
            $hasil = $this->hitungSkor($laporan, $referenceTime);

            return DB::transaction(function () use ($laporan, $hasil, $referenceTime) {
                $laporan->forceFill([
                    'skor_prioritas' => $hasil['skor'],
                    'skor_prioritas_status' => $hasil['status'],
                    'skor_prioritas_rincian' => $hasil['rincian'],
                    'skor_prioritas_updated_at' => $hasil['status'] === self::STATUS_VALID ? ($referenceTime ?? now()) : null,
                ])->saveQuietly();

                return $laporan->fresh(['kategori']);
            });
        } catch (Throwable $e) {
            Log::error('Gagal menghitung atau menyimpan skor prioritas laporan', [
                'laporan_id' => $laporan->id,
                'had_valid_score' => $hadValidScore,
                'error' => $e->getMessage(),
            ]);

            // Jaga agar skor valid sebelumnya TIDAK tertimpa oleh nilai null atau tidak sah
            return $laporan;
        }
    }

    /**
     * Menghitung ulang skor seluruh laporan yang terkait dengan kategori tertentu
     * ketika bobot kategori berubah (AC-42-05).
     */
    public function hitungUlangUntukKategori(KategoriInfrastruktur $kategori): int
    {
        $factors = config('infradaya.skor_prioritas.factors', []);
        $usesCategory = ($factors['kategori_bobot']['enabled'] ?? false) || ($factors['tingkat_keparahan']['enabled'] ?? false);

        if (! $usesCategory) {
            return 0;
        }

        $updatedCount = 0;

        $kategori->laporan()
            ->with('kategori')
            ->withCount('upvotes')
            ->chunkById(100, function ($laporanChunk) use (&$updatedCount) {
                foreach ($laporanChunk as $laporan) {
                    $this->hitungDanSimpan($laporan);
                    $updatedCount++;
                }
            });

        return $updatedCount;
    }

    /**
     * Menghitung ulang skor seluruh laporan aktif (menunggu_verifikasi dan diproses).
     */
    public function hitungUlangSemuaAktif(): int
    {
        $updatedCount = 0;

        LaporanKerusakan::with('kategori')
            ->withCount('upvotes')
            ->whereIn('status', ['menunggu_verifikasi', 'diproses'])
            ->chunkById(100, function ($laporanChunk) use (&$updatedCount) {
                foreach ($laporanChunk as $laporan) {
                    $this->hitungDanSimpan($laporan);
                    $updatedCount++;
                }
            });

        return $updatedCount;
    }
}
