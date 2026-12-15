<?php

namespace App\Http\Controllers\Admin;

use App\Data\LaporanAdminFilter;
use App\Data\PersetujuanLaporanData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifikasiRequest;
use App\Models\KategoriInfrastruktur;
use App\Services\SkorPrioritasService;
use App\Services\TimelineService;
use App\Services\VerifikasiLaporanService;
use App\Services\WilayahService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class VerifikasiController extends Controller
{
    public function __construct(
        protected VerifikasiLaporanService $verifikasiService,
        protected WilayahService $wilayahService,
        protected TimelineService $timelineService,
        protected SkorPrioritasService $skorPrioritasService,
    ) {}

    /**
     * Menampilkan daftar aduan kerusakan infrastruktur dengan filter multi-kriteria (PBI-13 & PBI-42).
     */
    public function index(Request $request): View
    {
        $request->validate([
            'tanggal_mulai' => 'nullable|date',
            'tanggal_akhir' => 'nullable|date|after_or_equal:tanggal_mulai',
        ], [
            'tanggal_mulai.date' => 'Format rentang tanggal tidak valid.',
            'tanggal_akhir.date' => 'Format rentang tanggal tidak valid.',
            'tanggal_akhir.after_or_equal' => 'Tanggal awal tidak boleh lebih besar dari tanggal akhir.',
        ]);

        $search = $request->query('search');
        $status = $request->query('status');
        $kategoriId = $request->query('kategori_id');
        $kecamatanId = $request->query('kecamatan_id');
        $tanggalMulai = $request->query('tanggal_mulai');
        $tanggalAkhir = $request->query('tanggal_akhir');
        $sort = $request->query('sort');

        try {
            $this->guardSimulatedDbError($request);

            $filters = array_merge(
                LaporanAdminFilter::fromRequest($request)->toArray(),
                ['sort' => $sort]
            );

            $laporanList = $this->verifikasiService->getPaginatedLaporanAdmin($filters);

            $kategoriList = KategoriInfrastruktur::orderBy('nama_kategori')->get();
            $kecamatanList = $this->wilayahService->getAllKecamatan();
            $skorConfigCheck = $this->skorPrioritasService->validasiKonfigurasi();
            $databaseError = null;
        } catch (\Throwable $e) {
            $laporanList = new LengthAwarePaginator([], 0, 10);
            $kategoriList = collect();
            $kecamatanList = collect();
            $skorConfigCheck = ['valid' => true, 'reason' => null];
            $databaseError = 'Kegagalan pemuatan data dari database. Silakan coba beberapa saat lagi.';
        }

        return view('admin.verifikasi.index', compact(
            'laporanList',
            'kategoriList',
            'kecamatanList',
            'search',
            'status',
            'kategoriId',
            'kecamatanId',
            'tanggalMulai',
            'tanggalAkhir',
            'sort',
            'skorConfigCheck',
            'databaseError'
        ));
    }

    /**
     * Menampilkan detail laporan kerusakan & bukti untuk verifikasi (PBI-14 & PBI-42).
     */
    public function show(int $id): View
    {
        $laporan = $this->verifikasiService->findLaporan($id);
        $timeline = $this->timelineService->buildTimeline($laporan);
        $skorConfigCheck = $this->skorPrioritasService->validasiKonfigurasi();

        if ($laporan->skor_prioritas_status === SkorPrioritasService::STATUS_BELUM_DIHITUNG) {
            $laporan = $this->skorPrioritasService->hitungDanSimpan($laporan);
        }

        return view('admin.verifikasi.show', compact('laporan', 'timeline', 'skorConfigCheck'));
    }

    /**
     * Menghitung ulang skor prioritas untuk satu laporan secara manual (PBI-42 / FR-42-05).
     */
    public function hitungSkor(int $id): RedirectResponse
    {
        $laporan = $this->verifikasiService->findLaporan($id);
        $updated = $this->skorPrioritasService->hitungDanSimpan($laporan);

        if ($updated->hasValidSkorPrioritas()) {
            return redirect()
                ->route('admin.verifikasi.show', $id)
                ->with('success', "Skor prioritas pendukung untuk {$updated->nomor_tiket} berhasil diperbarui (".number_format($updated->skor_prioritas, 2).'/100).');
        }

        return redirect()
            ->route('admin.verifikasi.show', $id)
            ->with('error', 'Skor prioritas belum dapat dihitung: '.($updated->skor_prioritas_rincian['reason'] ?? $updated->skor_prioritas_status_label));
    }

    /**
     * Memperbarui skor prioritas seluruh laporan aktif secara batch (PBI-42 / FR-42-05).
     */
    public function hitungSemuaSkor(): RedirectResponse
    {
        $count = $this->skorPrioritasService->hitungUlangSemuaAktif();

        return redirect()
            ->route('admin.verifikasi.index')
            ->with('success', "Pembaruan skor prioritas pendukung selesai diproses untuk {$count} laporan aktif.");
    }

    /**
     * Aksi terima aduan: validasi dan setujui laporan ke status diproses (PBI-14).
     */
    public function setujui(VerifikasiRequest $request, int $id): RedirectResponse
    {
        return $this->executeVerifikasiAction(
            $request,
            function () use ($request, $id): RedirectResponse {
                $approval = PersetujuanLaporanData::from([
                    'prioritas' => $request->validated('prioritas'),
                    'catatan' => $request->validated('catatan_verifikator'),
                ]);

                $laporan = $this->verifikasiService->setujuiLaporan(
                    $id,
                    auth()->id(),
                    $approval->prioritas,
                    $approval->catatan
                );

                return redirect()
                    ->route('admin.verifikasi.show', $id)
                    ->with('success', "Laporan {$laporan->nomor_tiket} berhasil disetujui dan dialihkan ke status Diproses.");
            },
            'Gagal memproses verifikasi: Gangguan koneksi database.'
        );
    }

    /**
     * Aksi tolak aduan: menolak laporan dengan catatan alasan penolakan wajib (PBI-14).
     */
    public function tolak(VerifikasiRequest $request, int $id): RedirectResponse
    {
        return $this->executeVerifikasiAction(
            $request,
            function () use ($request, $id): RedirectResponse {
                $laporan = $this->verifikasiService->tolakLaporan(
                    $id,
                    auth()->id(),
                    $request->validated('alasan_penolakan')
                );

                return redirect()
                    ->route('admin.verifikasi.index')
                    ->with('success', "Laporan {$laporan->nomor_tiket} berhasil ditolak dengan alasan yang telah dicatat.");
            },
            'Gagal memproses verifikasi: Gangguan koneksi database.'
        );
    }

    /**
     * Memperbarui skala prioritas penanganan laporan aktif (PBI-15).
     */
    public function updatePrioritas(VerifikasiRequest $request, int $id): RedirectResponse
    {
        return $this->executeVerifikasiAction(
            $request,
            function () use ($request, $id): RedirectResponse {
                $laporan = $this->verifikasiService->updatePrioritasLaporan(
                    $id,
                    auth()->id(),
                    $request->validated('prioritas')
                );

                return redirect()
                    ->route('admin.verifikasi.show', $id)
                    ->with('success', "Tingkat prioritas laporan {$laporan->nomor_tiket} berhasil diperbarui menjadi ".ucfirst($laporan->prioritas).'.');
            },
            'Gagal memperbarui prioritas: Gangguan koneksi database.'
        );
    }

    private function executeVerifikasiAction(Request $request, callable $action, string $dbErrorMessage): RedirectResponse
    {
        try {
            $this->guardSimulatedDbError($request);

            return $action();
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error', $dbErrorMessage);
        }
    }

    private function guardSimulatedDbError(Request $request): void
    {
        if (app()->environment('local', 'testing') && $request->boolean('simulate_db_error')) {
            throw new QueryException('sqlite', 'SIMULATED ERROR', [], new \Exception('Database connection lost'));
        }
    }
}