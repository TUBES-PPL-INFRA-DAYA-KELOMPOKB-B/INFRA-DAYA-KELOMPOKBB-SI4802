<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DisposisiPenugasan;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class SuratTugasController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $query = DisposisiPenugasan::with(['laporan.kategori', 'laporan.kelurahan.kecamatan', 'petugas']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_surat_tugas', 'like', "%{$search}%")
                  ->orWhereHas('laporan', function ($lq) use ($search) {
                      $lq->where('nomor_tiket', 'like', "%{$search}%");
                  })
                  ->orWhereHas('petugas', function ($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $disposisiList = $query->latest()->paginate(10);

        if (view()->exists('admin.surat-tugas.index')) {
            return view('admin.surat-tugas.index', compact('disposisiList', 'search'));
        }

        return redirect()->route('admin.disposisi.index');
    }

    public function show($id)
    {
        $disposisi = DisposisiPenugasan::with(['laporan.kategori', 'laporan.kelurahan.kecamatan', 'petugas'])->findOrFail($id);

        if (! $disposisi->laporan?->kategori || ! $disposisi->laporan?->latitude) {
            return redirect()->route('admin.surat-tugas.index')->with('error', 'Kategori Kerusakan dan Koordinat Geografis wajib tersedia.');
        }

        return view('admin.surat-tugas.show', compact('disposisi'));
    }

    public function pdf($id)
    {
        $disposisi = DisposisiPenugasan::with(['laporan.kategori', 'laporan.kelurahan.kecamatan', 'petugas'])->findOrFail($id);

        if (! $disposisi->laporan?->kategori || ! $disposisi->laporan?->latitude) {
            return redirect()->route('admin.surat-tugas.index')->with('error', 'Kategori Kerusakan dan Koordinat Geografis wajib tersedia.');
        }

        $pdf = Pdf::loadView('admin.surat-tugas.pdf', compact('disposisi'));
        return $pdf->download("surat-tugas-{$disposisi->nomor_surat_tugas}.pdf");
    }

    public function cetak($id)
    {
        $disposisi = DisposisiPenugasan::with(['laporan.kategori', 'laporan.kelurahan.kecamatan', 'petugas'])->findOrFail($id);
        return view('admin.surat-tugas.cetak', compact('disposisi'));
    }
}

