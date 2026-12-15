<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Http\Requests\Warga\LaporanKerusakanRequest;
use App\Models\LaporanKerusakan;
use App\Models\User;
use App\Services\KategoriService;
use App\Services\LaporanService;
use App\Services\TimelineService;
use App\Services\WilayahService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function __construct(
        protected LaporanService $laporanService,
    ) {}

    /**
     * [PBI-26] Menampilkan daftar riwayat laporan milik warga yang sedang login.
     */
    public function index(Request $request): View
    {
        $rawStatus = trim((string) $request->query('status', ''));
        $validStatuses = ['menunggu_verifikasi', 'diproses', 'selesai', 'ditolak'];
        $status = in_array($rawStatus, $validStatuses, true) ? $rawStatus : null;

        // Ambil ID langsung dari sesi login agar warga tidak bisa mengakses riwayat akun lain
        $wargaId = (int) auth()->id();
        $laporanList = $this->laporanService->getPaginatedLaporanWarga($wargaId, $status);
        $hasAnyLaporan = $this->laporanService->hasLaporanWarga($wargaId);

        return view('warga.laporan.index', compact('laporanList', 'status', 'hasAnyLaporan'));
    }

    private function ensureGuestOrWarga(): void
    {
        $user = auth()->user();

        if ($user !== null && !$user->isWarga()) {
            abort(403, 'Halaman ini hanya dapat diakses oleh tamu atau warga.');
        }
    }

    /**
     * Gunakan ID warga yang sedang login, atau akun sistem Warga Anonim untuk pelapor tanpa login.
     */
    private function resolveWargaId(): int
    {
        if (auth()->check()) {
            return (int) auth()->id();
        }

        $anonim = User::firstOrCreate(
            ['email' => 'anonim@infradaya.bandung.go.id'],
            [
                'name' => 'Warga Anonim',
                'password' => Hash::make(Str::random(32)),
                'role' => 'warga',
                'is_active' => true,
            ]
        );

        return (int) $anonim->id;
    }

    public function pilihWilayah(Request $request, WilayahService $wilayahService): View
    {
        $this->ensureGuestOrWarga();

        $kecamatanList = $wilayahService->getAllKecamatan();
        $selectedKecamatanId = $request->query('kecamatan_id');
        $selectedKelurahanId = $request->query('kelurahan_id');

        return view('warga.laporan.pilih-wilayah', compact('kecamatanList', 'selectedKecamatanId', 'selectedKelurahanId'));
    }

    public function create(Request $request, WilayahService $wilayahService, KategoriService $kategoriService): View
    {
        $this->ensureGuestOrWarga();

        $kecamatanList = $wilayahService->getAllKecamatan();
        $kategoriList = $kategoriService->getAllKategori();
        $selectedKecamatanId = $request->query('kecamatan_id');
        $selectedKelurahanId = $request->query('kelurahan_id');

        return view('warga.laporan.create', compact('kecamatanList', 'kategoriList', 'selectedKecamatanId', 'selectedKelurahanId'));
    }

    public function store(LaporanKerusakanRequest $request): RedirectResponse
    {
        try {
            $wargaId = $this->resolveWargaId();

            $laporan = $this->laporanService->createLaporan(
                $wargaId,
                $request->validated(),
                $request->file('foto_bukti_sebelum')
            );

            if (auth()->check()) {
                return redirect()
                    ->route('warga.laporan.show', $laporan->id)
                    ->with('success', "Laporan kerusakan berhasil dikirim dengan Nomor Tiket: {$laporan->nomor_tiket}.");
            }

            return redirect()
                ->route('tracking.publik', ['nomor_tiket' => $laporan->nomor_tiket])
                ->with('success', "Laporan kerusakan berhasil dikirim dengan Nomor Tiket: {$laporan->nomor_tiket}. Simpan nomor tiket ini untuk melacak progres perbaikan.");
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan sistem saat menyimpan laporan. Berkas telah dibersihkan, silakan coba beberapa saat lagi.');
        }
    }

    /**
     * [PBI-25] Menampilkan detail laporan beserta linimasa statusnya.
     */
    public function show(LaporanKerusakan $laporan, TimelineService $timelineService): View
    {
        // Tolak dengan HTTP 403 jika warga mencoba membuka laporan milik warga lain (LaporanPolicy::view)
        Gate::authorize('view', $laporan);

        $laporan->load([
            'kelurahan.kecamatan',
            'kategori',
            'riwayatStatus.user',
            'disposisi.petugas',
            'umpanBalik',
            'komentarLaporan.user',
        ]);

        $timeline = $timelineService->buildTimeline($laporan);

        return view('warga.laporan.show', compact('laporan', 'timeline'));
    }

    public function edit(LaporanKerusakan $laporan, WilayahService $wilayahService, KategoriService $kategoriService): View
    {
        Gate::authorize('view', $laporan);

        $isReadOnly = ! $laporan->canBeModifiedByWarga();
        $kecamatanList = $wilayahService->getAllKecamatan();
        $kategoriList = $kategoriService->getAllKategori();

        return view('warga.laporan.edit', compact('laporan', 'kecamatanList', 'kategoriList', 'isReadOnly'));
    }

    public function update(LaporanKerusakanRequest $request, LaporanKerusakan $laporan): RedirectResponse
    {
        Gate::authorize('update', $laporan);

        if (! $laporan->canBeModifiedByWarga()) {
            abort(403, 'Laporan kerusakan tidak dapat diubah karena status bukan menunggu verifikasi.');
        }

        $this->laporanService->updateLaporan(
            $laporan,
            $request->validated(),
            $request->file('foto_bukti_sebelum')
        );

        return redirect()
            ->route('warga.laporan.show', $laporan->id)
            ->with('success', 'Perubahan laporan kerusakan berhasil disimpan.');
    }

    public function destroy(Request $request, LaporanKerusakan $laporan): RedirectResponse
    {
        Gate::authorize('delete', $laporan);

        if (! $laporan->canBeCancelledByWarga()) {
            abort(403, 'Laporan kerusakan tidak dapat dibatalkan karena status bukan menunggu verifikasi.');
        }

        $validated = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan_pembatalan.required' => 'Alasan pembatalan laporan wajib diisi.',
            'alasan_pembatalan.min' => 'Alasan pembatalan minimal 5 karakter.',
            'alasan_pembatalan.max' => 'Alasan pembatalan maksimal 500 karakter.',
        ]);

        $nomorTiket = $laporan->nomor_tiket;
        $this->laporanService->cancelLaporan($laporan, $validated['alasan_pembatalan'], auth()->id());

        return redirect()
            ->route('warga.laporan.saya')
            ->with('success', "Laporan {$nomorTiket} berhasil dibatalkan.");
    }
}