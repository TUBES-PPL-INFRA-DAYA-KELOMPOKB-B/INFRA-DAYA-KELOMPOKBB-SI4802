<?php

namespace App\Services;

use App\Models\DisposisiPenugasan;
use App\Models\HasilPerbaikan;
use App\Models\RiwayatStatus;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PetugasService
{
    // ==========================================
    // PBI-17 (IFD-18): Pengelolaan Petugas Lapangan (Admin DSDABM)
    // ==========================================

    /**
     * Mengambil daftar petugas lapangan dengan pencarian, filter status, dan paginasi (AC17-03, AC17-04).
     */
    public function getPaginatedPetugas(
        ?string $search = null,
        ?string $status = null,
        int $perPage = 10
    ): LengthAwarePaginator {
        $query = User::where('role', 'petugas')->withCount([
            'penugasanPetugas as total_tugas',
            'penugasanPetugas as tugas_aktif' => fn ($tasks) => $this->belumSelesai($tasks),
        ]);

        if ($search) {
            $query->whereAny(['name', 'email'], 'like', "%{$search}%");
        }
        if (in_array($status, ['aktif', 'nonaktif'], true)) {
            $query->where('is_active', $status === 'aktif');
        }

        return $query->orderBy('name')->paginate($perPage)->withQueryString();
    }

    /**
     * Memeriksa apakah terdapat akun petugas sama sekali di database (AC17-05).
     */
    public function hasAnyPetugas(): bool
    {
        return User::where('role', 'petugas')->exists();
    }

    /**
     * Mengambil ringkasan metrik petugas lapangan untuk kartu ringkasan.
     */
    public function getMetrics(): array
    {
        $counts = User::where('role', 'petugas')
            ->selectRaw(
                'COUNT(*) AS total,
                 COUNT(CASE WHEN is_active = ? THEN 1 END) AS aktif,
                 COUNT(CASE WHEN is_active = ? THEN 1 END) AS nonaktif',
                [true, false]
            )
            ->first();

        $bertugas = User::where('role', 'petugas')
            ->whereHas('penugasanPetugas', fn ($q) => $this->belumSelesai($q))
            ->count();

        return [
            'totalPetugas' => (int) $counts->total,
            'totalAktif' => (int) $counts->aktif,
            'totalNonaktif' => (int) $counts->nonaktif,
            'totalSedangBertugas' => $bertugas,
        ];
    }

    /**
     * Mengambil data detail petugas beserta riwayat penugasan (AC17-12, AC17-18).
     */
    public function findPetugas(int $id): User
    {
        return User::where('role', 'petugas')
            ->with([
                'penugasanPetugas' => function ($query) {
                    $query->with([
                        'laporan.kelurahan.kecamatan',
                        'laporan.kategori',
                        'admin',
                    ])->orderBy('created_at', 'desc');
                },
            ])
            ->findOrFail($id);
    }

    /**
     * Menambahkan akun petugas lapangan baru (AC17-06, AC17-07, AC17-09).
     */
    public function createPetugas(array $data): User
    {
        return DB::transaction(function () use ($data) {
            return User::create([
                ...$this->identitasPetugas($data),
                'password' => Hash::make($data['password']),
                'role' => 'petugas',
                'is_active' => true,
            ]);
        });
    }

    /**
     * Memperbarui identitas petugas (hanya nama, email, dan telepon) (AC17-11).
     */
    public function updatePetugas(User $petugas, array $data): User
    {
        return DB::transaction(function () use ($petugas, $data) {
            $target = $this->kunciPetugas($petugas->id);
            $target->fill($this->identitasPetugas($data));
            $target->save();

            return $target;
        });
    }

    /**
     * Mengubah status aktif/nonaktif akun petugas dengan proteksi konkurensi (AC17-13, AC17-14, AC17-17, AC17-22).
     *
     * @return array{success: bool, message: string, status?: string, blocking_tasks?: Collection}
     */
    public function toggleStatus(int $id, ?bool $target = null): array
    {
        return \App\Support\TransaksiPenugasan::jalankan(function () use ($id, $target) {
            $petugas = $this->kunciPetugas($id);
            if ($target === (bool) $petugas->is_active) {
                return [
                    'success' => true,
                    'message' => 'Status petugas sudah sesuai.',
                    'status' => $target ? 'aktif' : 'nonaktif',
                ];
            }

            if ($petugas->is_active) {
                $query = $this->belumSelesai($petugas->penugasanPetugas()->getQuery());
                $query->with('laporan');
                $blockingTasks = $query->lockForUpdate()->get();

                if ($blockingTasks->isNotEmpty()) {
                    return [
                        'success' => false,
                        'message' => 'Petugas tidak dapat dinonaktifkan karena masih memiliki tugas penugasan yang belum selesai.',
                        'blocking_tasks' => $blockingTasks,
                    ];
                }
            }

            $aktif = ! $petugas->is_active;
            $petugas->is_active = $aktif;
            $petugas->save();
            $aksi = $aktif ? 'diaktifkan kembali' : 'dinonaktifkan';

            return [
                'success' => true,
                'message' => "Petugas {$petugas->name} berhasil {$aksi}.",
                'status' => $aktif ? 'aktif' : 'nonaktif',
            ];
        });
    }

    private function belumSelesai(Builder $query): Builder
    {
        return $query->where('status_penugasan', '!=', 'selesai');
    }

    private function kunciPetugas(int $id): User
    {
        return User::where('role', 'petugas')->lockForUpdate()->findOrFail($id);
    }

    private function identitasPetugas(array $data): array
    {
        ['name' => $name, 'email' => $email, 'phone' => $phone] = $data;

        return [
            'name' => trim($name),
            'email' => strtolower(trim($email)),
            'phone' => trim($phone),
        ];
    }

    // ==========================================
    // Fitur Petugas Lapangan (Tugas Lapangan)
    // ==========================================

    /**
     * Mengambil daftar tugas penugasan lapangan milik petugas tertentu secara terpaginasi.
     * Sesuai FR-19.1 - FR-19.4: filter status, pencarian, dan pengurutan default prioritas tertinggi lalu disposisi terlama.
     */
    public function getPaginatedTugas(
        int $petugasId,
        ?string $status = null,
        ?string $search = null,
        ?string $sort = null,
        int $perPage = 9
    ): LengthAwarePaginator {
        $query = DisposisiPenugasan::with([
            'laporan.kelurahan.kecamatan',
            'laporan.kategori',
            'laporan.warga',
            'admin',
        ])
            ->where('petugas_id', $petugasId);

        if ($status && in_array(strtolower($status), ['ditugaskan', 'diterima', 'sedang_dikerjakan', 'dalam_pengerjaan', 'selesai'], true)) {
            if (in_array(strtolower($status), ['sedang_dikerjakan', 'dalam_pengerjaan'], true)) {
                $query->whereIn('status_penugasan', ['sedang_dikerjakan', 'dalam_pengerjaan']);
            } else {
                $query->where('status_penugasan', strtolower($status));
            }
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_surat_tugas', 'like', "%{$search}%")
                    ->orWhereHas('laporan', function ($lq) use ($search) {
                        $lq->where('nomor_tiket', 'like', "%{$search}%")
                            ->orWhere('judul', 'like', "%{$search}%")
                            ->orWhere('deskripsi_kondisi', 'like', "%{$search}%")
                            ->orWhereHas('kelurahan', function ($kq) use ($search) {
                                $kq->where('nama_kelurahan', 'like', "%{$search}%")
                                    ->orWhereHas('kecamatan', function ($kcq) use ($search) {
                                        $kcq->where('nama_kecamatan', 'like', "%{$search}%");
                                    });
                            });
                    });
            });
        }

        $query->join('laporan_kerusakan', 'disposisi_penugasan.laporan_id', '=', 'laporan_kerusakan.id')
            ->select('disposisi_penugasan.*');

        if ($sort === 'terbaru') {
            $query->orderBy('disposisi_penugasan.tanggal_disposisi', 'desc')
                  ->orderBy('disposisi_penugasan.id', 'desc');
        } elseif ($sort === 'terlama') {
            $query->orderBy('disposisi_penugasan.tanggal_disposisi', 'asc')
                  ->orderBy('disposisi_penugasan.id', 'asc');
        } elseif ($sort === 'tenggat') {
            $query->orderBy('disposisi_penugasan.tenggat_waktu', 'asc');
        } else {
            // Default FR-19.3: Prioritas tertinggi lalu tanggal disposisi terlama
            $query->orderByRaw("
                CASE laporan_kerusakan.prioritas
                    WHEN 'tinggi' THEN 1
                    WHEN 'sedang' THEN 2
                    WHEN 'rendah' THEN 3
                    ELSE 4
                END ASC
            ")
            ->orderBy('disposisi_penugasan.tanggal_disposisi', 'asc')
            ->orderBy('disposisi_penugasan.id', 'asc');
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Mengambil detail tugas tertentu dan memverifikasi kepemilikan petugas (IDOR prevention).
     */
    public function getTugasDetail(int $disposisiId, int $petugasId): DisposisiPenugasan
    {
        $disposisi = DisposisiPenugasan::with([
            'laporan.kelurahan.kecamatan',
            'laporan.kategori',
            'laporan.warga',
            'laporan.riwayatStatus.user',
            'admin',
            'petugas',
            'hasilPerbaikan',
        ])->findOrFail($disposisiId);

        if ($disposisi->petugas_id !== $petugasId) {
            throw new HttpException(403, 'Anda tidak memiliki hak akses terhadap tugas penugasan ini.');
        }

        return $disposisi;
    }

    /**
     * Menerima tugas penugasan oleh petugas lapangan (FR-19.8 / PBI-19).
     * Mengubah status penugasan dari 'ditugaskan' menjadi 'diterima' dan mencatat riwayat log.
     */
    public function acceptTask(int $disposisiId, int $petugasId): DisposisiPenugasan
    {
        $disposisi = $this->getTugasDetail($disposisiId, $petugasId);

        if (! $disposisi->canBeAccepted()) {
            throw new HttpException(422, 'Tugas ini tidak dalam status siap diterima (status saat ini: ' . $disposisi->status_penugasan . ').');
        }

        return DB::transaction(function () use ($disposisi, $petugasId) {
            $disposisi->update([
                'status_penugasan' => 'diterima',
            ]);

            $petugas = User::find($petugasId);
            $namaPetugas = $petugas ? $petugas->name : 'Petugas Lapangan';

            RiwayatStatus::create([
                'laporan_id' => $disposisi->laporan_id,
                'user_id' => $petugasId,
                'status' => 'diproses',
                'keterangan' => "Tugas penanganan laporan diterima oleh petugas {$namaPetugas}.",
            ]);

            return $disposisi->fresh();
        });
    }

    /**
     * Memulai pelaksanaan pengerjaan lapangan oleh petugas.
     */
    public function mulaiPengerjaan(int $disposisiId, int $petugasId): DisposisiPenugasan
    {
        $disposisi = $this->getTugasDetail($disposisiId, $petugasId);

        if (! $disposisi->canBeStarted()) {
            throw new HttpException(422, 'Tugas ini tidak dalam status siap dikerjakan.');
        }

        return DB::transaction(function () use ($disposisi, $petugasId) {
            $disposisi->update([
                'status_penugasan' => 'sedang_dikerjakan',
            ]);

            $petugas = User::find($petugasId);
            $namaPetugas = $petugas ? $petugas->name : 'Petugas Lapangan';

            RiwayatStatus::create([
                'laporan_id' => $disposisi->laporan_id,
                'user_id' => $petugasId,
                'status' => 'diproses',
                'keterangan' => "Petugas {$namaPetugas} telah memulai penanganan teknis di lokasi.",
            ]);

            return $disposisi->fresh();
        });
    }

    /**
     * Memperbarui progres pengerjaan, catatan perbaikan, dan/atau foto bukti perbaikan (PBI-20).
     * Sesuai FR-20.1 - FR-20.9.
     */
    public function updateProgres(
        int $disposisiId,
        int $petugasId,
        ?string $catatanPerbaikan = null,
        ?UploadedFile $fotoBukti = null,
        ?string $statusPenugasan = null
    ): DisposisiPenugasan {
        $disposisi = $this->getTugasDetail($disposisiId, $petugasId);

        // FR-20.8: Petugas hanya dapat memperbarui progres dan mengunggah foto untuk tugas yang ditugaskan kepada dirinya dan belum ditutup/selesai.
        if ($disposisi->isSelesai()) {
            throw new HttpException(422, 'Tugas ini sudah selesai dan tidak dapat diperbarui lagi.');
        }

        // Tentukan status penugasan baru jika diberikan atau transisi otomatis (FR-20.1)
        $targetStatus = $statusPenugasan ?: $disposisi->status_penugasan;

        // Jika saat ini 'ditugaskan' atau 'diterima', dan petugas memperbarui progres, maka otomatis beralih ke 'sedang_dikerjakan'
        if (in_array($disposisi->status_penugasan, ['ditugaskan', 'diterima'], true) && ! $statusPenugasan) {
            $targetStatus = 'sedang_dikerjakan';
        }

        if ($targetStatus === 'dalam_pengerjaan') {
            $targetStatus = 'sedang_dikerjakan';
        }

        return DB::transaction(function () use ($disposisi, $petugasId, $catatanPerbaikan, $fotoBukti, $targetStatus) {
            $perubahan = $this->dataProgres($catatanPerbaikan, $fotoBukti);
            $berubah = $disposisi->status_penugasan !== $targetStatus;

            HasilPerbaikan::updateOrCreate(
                ['disposisi_id' => $disposisi->id],
                ['petugas_id' => $petugasId] + $perubahan
            );

            $disposisi->update(['status_penugasan' => $targetStatus] + $perubahan);
            $this->sinkronkanLaporan($disposisi, $targetStatus, $perubahan);

            RiwayatStatus::create([
                'laporan_id' => $disposisi->laporan_id,
                'user_id' => $petugasId,
                'status' => 'diproses',
                'keterangan' => $this->keteranganProgres($petugasId, $berubah ? $targetStatus : null, $perubahan),
            ]);

            return $disposisi->fresh(['hasilPerbaikan', 'laporan.riwayatStatus.user']);
        });
    }

    private function dataProgres(?string $catatan, ?UploadedFile $foto): array
    {
        $data = [];
        if ($catatan !== null) {
            $data['catatan_perbaikan'] = $catatan;
        }
        if ($foto !== null) {
            $path = FileUploadService::storePublicFile($foto, 'laporan/sesudah');
            if ($path !== null) {
                $data['foto_bukti_sesudah'] = $path;
            }
        }

        return $data;
    }

    private function sinkronkanLaporan(DisposisiPenugasan $disposisi, string $status, array $data): void
    {
        if ($status === 'sedang_dikerjakan') {
            $data['status'] = 'diproses';
        }
        if ($data !== []) {
            $disposisi->laporan->update($data);
        }
    }

    private function keteranganProgres(int $petugasId, ?string $statusBaru, array $data): string
    {
        $petugas = User::find($petugasId);
        $nama = $petugas ? $petugas->name : 'Petugas Lapangan';
        $pesan = $statusBaru === null
            ? "Progres penanganan diperbarui oleh {$nama}."
            : "Status penugasan diubah menjadi [{$statusBaru}] oleh {$nama}.";

        if (!empty($data['catatan_perbaikan'])) {
            $pesan .= ' Catatan: '.$data['catatan_perbaikan'];
        }
        if (!empty($data['foto_bukti_sesudah'])) {
            $pesan .= ' (Foto bukti hasil perbaikan diunggah)';
        }

        return $pesan;
    }

    /**
     * Menyelesaikan tugas pengerjaan dengan unggahan foto bukti sesudah dan catatan teknis (PBI-21 / FR-21.1 - FR-21.7).
     * Dapat dipanggil melalui aksi completeTask().
     */
    public function selesaikanTugas(
        int $disposisiId,
        int $petugasId,
        ?UploadedFile $fotoSesudah,
        string $catatanPerbaikan
    ): DisposisiPenugasan {
        $disposisi = $this->getTugasDetail($disposisiId, $petugasId);

        // FR-21.7: Tugas yang sudah selesai tidak dapat ditutup ulang (penutupan ganda ditolak)
        if (! $disposisi->canBeCompleted() || $disposisi->isSelesai()) {
            throw new HttpException(422, 'Tugas ini sudah selesai atau tidak dapat diselesaikan kembali.');
        }

        $path = $fotoSesudah
            ? FileUploadService::storePublicFile($fotoSesudah, 'laporan/sesudah')
            : ($disposisi->foto_bukti_sesudah ?: $disposisi->hasilPerbaikan?->foto_bukti_sesudah);

        return DB::transaction(function () use ($disposisi, $petugasId, $path, $catatanPerbaikan) {
            $now = now();

            $disposisi->update([
                'status_penugasan' => 'selesai',
                'foto_bukti_sesudah' => $path,
                'catatan_perbaikan' => $catatanPerbaikan,
                'tanggal_selesai' => $now->toDateString(),
            ]);

            $disposisi->laporan->update([
                'status' => 'selesai',
                'foto_bukti_sesudah' => $path,
                'catatan_perbaikan' => $catatanPerbaikan,
                'selesai_at' => $now,
            ]);

            HasilPerbaikan::updateOrCreate(
                ['disposisi_id' => $disposisi->id],
                [
                    'petugas_id' => $petugasId,
                    'catatan_perbaikan' => $catatanPerbaikan,
                    'foto_bukti_sesudah' => $path,
                    'tanggal_selesai' => $now->toDateString(),
                ]
            );

            $petugas = User::find($petugasId);
            $namaPetugas = $petugas ? $petugas->name : 'Petugas Lapangan';

            RiwayatStatus::create([
                'laporan_id' => $disposisi->laporan_id,
                'user_id' => $petugasId,
                'status' => 'selesai',
                'keterangan' => "Perbaikan tuntas oleh {$namaPetugas}. Catatan: {$catatanPerbaikan}",
            ]);

            return $disposisi->fresh(['hasilPerbaikan']);
        });
    }

    /**
     * Alias aksi completeTask sesuai FR-21.1 pada PRD.
     */
    public function completeTask(
        int $disposisiId,
        int $petugasId,
        ?UploadedFile $fotoSesudah,
        string $catatanPerbaikan
    ): DisposisiPenugasan {
        return $this->selesaikanTugas($disposisiId, $petugasId, $fotoSesudah, $catatanPerbaikan);
    }

    /**
     * Mengambil statistik ringkasan tugas untuk kartu metrik petugas.
     */
    public function getStatistikTugas(int $petugasId): array
    {
        $baseQuery = DisposisiPenugasan::where('petugas_id', $petugasId);

        return [
            'total' => (clone $baseQuery)->count(),
            'ditugaskan' => (clone $baseQuery)->where('status_penugasan', 'ditugaskan')->count(),
            'diterima' => (clone $baseQuery)->where('status_penugasan', 'diterima')->count(),
            'sedang_dikerjakan' => (clone $baseQuery)->whereIn('status_penugasan', ['sedang_dikerjakan', 'dalam_pengerjaan'])->count(),
            'selesai' => (clone $baseQuery)->where('status_penugasan', 'selesai')->count(),
        ];
    }
}
