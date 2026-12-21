<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KategoriInfrastrukturRequest;
use App\Services\KategoriService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function __construct(protected KategoriService $kategoriService) {}

    // Berfungsi untuk menampilkan daftar kategori kerusakan beserta filter pencarian dan tingkat keparahan (PBI-10 & PBI-11)
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $keparahan = $request->query('keparahan') ?? $request->query('tingkat_keparahan');

        $kategoriList = $this->kategoriService->getPaginatedKategori($search, $keparahan);

        return view('admin.kategori.index', compact('kategoriList', 'search', 'keparahan'));
    }

    // Berfungsi untuk menampilkan halaman form tambah kategori infrastruktur baru (PBI-10)
    public function create(): View
    {
        return view('admin.kategori.create');
    }

    // Berfungsi untuk memvalidasi dan menyimpan data kategori infrastruktur baru ke database (PBI-10)
    public function store(KategoriInfrastrukturRequest $request): RedirectResponse
    {
        $this->kategoriService->createKategori($request->validated());

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', 'Kategori infrastruktur baru berhasil ditambahkan.');
    }

    // Berfungsi untuk menampilkan halaman form edit kategori berdasarkan ID yang dipilih (PBI-10)
    public function edit(int $id): View
    {
        $kategori = $this->kategoriService->findKategori($id);

        return view('admin.kategori.edit', compact('kategori'));
    }

    // Berfungsi untuk memperbarui data kategori infrastruktur yang sudah ada di database (PBI-10)
    public function update(KategoriInfrastrukturRequest $request, int $id): RedirectResponse
    {
        $this->kategoriService->updateKategori($id, $request->validated());

        return redirect()
            ->route('admin.kategori.index')
            ->with('success', 'Data kategori infrastruktur berhasil diperbarui.');
    }

    // Berfungsi untuk menghapus kategori infrastruktur jika belum memiliki laporan terkait (PBI-10)
    public function destroy(int $id): RedirectResponse
    {
        try {
            $this->kategoriService->deleteKategori($id);

            return redirect()
                ->route('admin.kategori.index')
                ->with('success', 'Kategori infrastruktur berhasil dihapus.');
        } catch (\DomainException $e) {
            return redirect()
                ->route('admin.kategori.index')
                ->with('error', $e->getMessage());
        }
    }
}
