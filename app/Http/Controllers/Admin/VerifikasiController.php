<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifikasiRequest;
use App\Models\KategoriInfrastruktur;
use App\Services\LaporanService;
use App\Services\TimelineService;
use App\Services\WilayahService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifikasiController extends Controller
{
    public function __construct(
        protected LaporanService $laporanService,
        protected WilayahService $wilayahService,
        protected TimelineService $timelineService,
    ) {}

    /**
     * Menampilkan daftar aduan kerusakan infrastruktur dengan filter multi-kriteria (PBI-13).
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

        try {
            if (app()->environment('local', 'testing') && $request->boolean('simulate_db_error')) {
                throw new \Illuminate\Database\QueryException('sqlite', 'SIMULATED ERROR', [], new \Exception('Database connection lost'));
            }

            $laporanList = $this->laporanService->getPaginatedLaporanAdmin(
                $search,
                $status,
                $kategoriId ? (int) $kategoriId : null,
                $kecamatanId ? (int) $kecamatanId : null,
                $tanggalMulai,
                $tanggalAkhir
            );

            $kategoriList = KategoriInfrastruktur::orderBy('nama_kategori')->get();
            $kecamatanList = $this->wilayahService->getAllKecamatan();
            $databaseError = null;
        } catch (\Throwable $e) {
            $laporanList = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10);
            $kategoriList = collect();
            $kecamatanList = collect();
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
            'databaseError'
        ));
    }

    /**
     * Menampilkan detail laporan kerusakan & bukti untuk verifikasi (PBI-14).
     */
    public function show(int $id): View
    {
        $laporan = $this->laporanService->findLaporan($id);
        $timeline = $this->timelineService->buildTimeline($laporan);

        return view('admin.verifikasi.show', compact('laporan', 'timeline'));
    }

    /**
     * Aksi terima aduan: validasi dan setujui laporan ke status diproses (PBI-14).
     */
    public function setujui(VerifikasiRequest $request, int $id): RedirectResponse
    {
        try {
            if (app()->environment('local', 'testing') && $request->boolean('simulate_db_error')) {
                throw new \Illuminate\Database\QueryException('sqlite', 'SIMULATED ERROR', [], new \Exception('Database connection lost'));
            }

            $laporan = $this->laporanService->setujuiLaporan(
                $id,
                auth()->id(),
                $request->validated('prioritas'),
                $request->validated('catatan_verifikator')
            );

            return redirect()
                ->route('admin.verifikasi.show', $id)
                ->with('success', "Laporan {$laporan->nomor_tiket} berhasil disetujui dan dialihkan ke status Diproses.");
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memproses verifikasi: Gangguan koneksi database.');
        }
    }

    /**
     * Aksi tolak aduan: menolak laporan dengan catatan alasan penolakan wajib (PBI-14).
     */
    public function tolak(VerifikasiRequest $request, int $id): RedirectResponse
    {
        try {
            if (app()->environment('local', 'testing') && $request->boolean('simulate_db_error')) {
                throw new \Illuminate\Database\QueryException('sqlite', 'SIMULATED ERROR', [], new \Exception('Database connection lost'));
            }

            $laporan = $this->laporanService->tolakLaporan(
                $id,
                auth()->id(),
                $request->validated('alasan_penolakan')
            );

            return redirect()
                ->route('admin.verifikasi.index')
                ->with('success', "Laporan {$laporan->nomor_tiket} berhasil ditolak dengan alasan yang telah dicatat.");
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memproses verifikasi: Gangguan koneksi database.');
        }
    }

    /**
     * Memperbarui skala prioritas penanganan laporan aktif (PBI-15).
     */
    public function updatePrioritas(VerifikasiRequest $request, int $id): RedirectResponse
    {
        try {
            if (app()->environment('local', 'testing') && $request->boolean('simulate_db_error')) {
                throw new \Illuminate\Database\QueryException('sqlite', 'SIMULATED ERROR', [], new \Exception('Database connection lost'));
            }

            $laporan = $this->laporanService->updatePrioritasLaporan(
                $id,
                auth()->id(),
                $request->validated('prioritas')
            );

            return redirect()
                ->route('admin.verifikasi.show', $id)
                ->with('success', "Tingkat prioritas laporan {$laporan->nomor_tiket} berhasil diperbarui menjadi " . ucfirst($laporan->prioritas) . '.');
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memperbarui prioritas: Gangguan koneksi database.');
        }
    }
}
