<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DisposisiPenugasan;
use App\Services\SuratTugasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SuratTugasController extends Controller
{
    private const RELASI = ['laporan.kategori', 'laporan.kelurahan.kecamatan', 'petugas', 'admin'];

    public function index(Request $request)
    {
        $search = trim((string) $request->string('search'));
        $query = DisposisiPenugasan::with(['laporan', 'petugas']);
        if ($search !== '') {
            $pattern = "%{$search}%";
            $query->where(function ($match) use ($pattern) {
                $match->where('nomor_surat_tugas', 'like', $pattern)
                    ->orWhereRelation('laporan', 'nomor_tiket', 'like', $pattern)
                    ->orWhereRelation('petugas', 'name', 'like', $pattern);
            });
        }

        $disposisiList = $query->latest()->orderByDesc('id')->paginate(10)->withQueryString();

        return view('admin.surat-tugas.index', compact('disposisiList', 'search'));
    }

    public function show($id)
    {
        return $this->renderSurat($id, 'show');
    }

    public function cetak($id)
    {
        return $this->renderSurat($id, 'cetak');
    }

    private function renderSurat($id, string $template)
    {
        $data = $this->dataSurat($id);
        if ($data instanceof RedirectResponse) {
            return $data;
        }

        return view('admin.surat-tugas.'.$template, $data);
    }

    public function pdf($id, SuratTugasService $service)
    {
        $data = $this->dataSurat($id);
        if ($data instanceof RedirectResponse) {
            return $data;
        }

        $disposisi = $data['disposisi'];
        try {
            return $service->generatePdf($disposisi, $data['waktuDokumen'])
                ->download("surat-tugas-{$disposisi->nomor_surat_tugas}.pdf");
        } catch (\Throwable $error) {
            report($error);

            return redirect()->route('admin.surat-tugas.index')
                ->with('error', 'PDF gagal dibuat. Silakan coba lagi.');
        }
    }

    private function dataSurat($id): array|RedirectResponse
    {
        $disposisi = DisposisiPenugasan::with(self::RELASI)->findOrFail($id);
        $laporan = $disposisi->laporan;
        if (!$laporan || !$disposisi->petugas || !$disposisi->admin) {
            return $this->tidakLengkap('Data laporan, petugas, atau admin tidak tersedia.');
        }
        if ($laporan->latitude === null || $laporan->longitude === null) {
            return $this->tidakLengkap('Koordinat geografis laporan belum lengkap.');
        }
        $wajib = [
            $disposisi->nomor_surat_tugas, $disposisi->tanggal_disposisi,
            $disposisi->catatan_instruksi, $disposisi->petugas->name,
            $laporan->nomor_tiket, $laporan->judul, $laporan->prioritas,
            $laporan->kategori?->nama_kategori, $laporan->kelurahan?->nama_kelurahan,
            $laporan->kelurahan?->kecamatan?->nama_kecamatan,
        ];
        if (array_filter($wajib, 'blank')) {
            return $this->tidakLengkap('Lengkapi identitas surat, instruksi, kategori, dan wilayah laporan.');
        }

        return ['disposisi' => $disposisi, 'waktuDokumen' => Carbon::now('Asia/Jakarta')];
    }

    private function tidakLengkap(string $pesan): RedirectResponse
    {
        return redirect()->route('admin.surat-tugas.index')->with('error', $pesan);
    }
}
