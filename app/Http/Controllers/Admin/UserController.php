<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserCreateRequest;
use App\Http\Requests\Admin\UserUpdateRequest;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(protected UserService $userService) {}

    /**
     * [PBI-04 / IFD-8] Menampilkan daftar pengguna dengan filter pencarian dan peran (Role RBAC).
     */
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $role = $request->query('role');

        $users = $this->userService->getPaginatedUsers($search, $role);

        return view('admin.users.index', compact('users', 'search', 'role'));
    }

    /**
     * [PBI-04] Menampilkan halaman form pendaftaran pengguna baru.
     */
    public function create(): View
    {
        return view('admin.users.create');
    }

    /**
     * [PBI-04 / TC01-02] Menyimpan akun pengguna baru ke basis data.
     */
    public function store(UserCreateRequest $request): RedirectResponse
    {
        $this->userService->createUser(
            $request->validated(),
            $request->file('avatar')
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    /**
     * [PBI-04] Menampilkan halaman detail profil dan riwayat aktivitas akun.
     */
    public function show(int $id): View
    {
        $user = $this->userService->findUser($id);

        return view('admin.users.show', compact('user'));
    }

    /**
     * [PBI-04] Menampilkan halaman edit/pembaruan data profil pengguna.
     */
    public function edit(int $id): View
    {
        $user = $this->userService->findUser($id);

        return view('admin.users.edit', compact('user'));
    }

    /**
     * [PBI-04 / TC01-06] Menyimpan pembaruan profil pengguna & password baru.
     */
    public function update(UserUpdateRequest $request, int $id): RedirectResponse
    {
        try {
            $this->userService->updateUser(
                $id,
                $request->validated(),
                $request->file('avatar')
            );
        } catch (\DomainException $e) {
            return redirect()
                ->route('admin.users.edit', $id)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * [PBI-05 / AC 5.2 & TC02-02] Aksi mutasi hak akses peran (Role RBAC).
     */
    public function updateRole(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:admin,petugas,pimpinan,warga'],
        ], [
            'role.required' => 'Peran pengguna wajib dipilih.',
            'role.in' => 'Peran yang dipilih tidak valid.',
        ]);

        try {
            $user = $this->userService->updateUserRole($id, $validated['role']);
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', "Peran pengguna {$user->name} berhasil diubah menjadi {$user->role}.");
    }

    /**
     * [PBI-04 & PBI-06 / TC01-10 & TC-LOG-01] Mengubah status aktivasi akun (Aktif / Nonaktif - Soft Deactivation).
     */
    public function toggleActive(Request $request, int $id): RedirectResponse
    {
        // Proteksi Anti Self-Lockout: Admin dilarang menonaktifkan akunnya sendiri saat sedang login
        if (auth()->id() === $id) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri saat sedang masuk.');
        }

        try {
            $user = $this->userService->toggleUserStatus($id, $request->input('reason'));
        } catch (\DomainException $e) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', $e->getMessage());
        }

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        Log::info("Status aktivasi akun user ID {$user->id} ({$user->name}) berhasil {$statusText} oleh Admin ID ".auth()->id());

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Status akun pengguna {$user->name} berhasil {$statusText}.");
    }

    /**
     * [PBI-04 / TC01-07, TC01-08, TC01-09] Menghapus akun pengguna dari sistem.
     * Ditolak otomatis jika akun memiliki riwayat transaksi (laporan/disposisi).
     */
    public function destroy(int $id): RedirectResponse
    {
        // Proteksi: Admin dilarang menghapus akunnya sendiri yang sedang aktif digunakan
        if (auth()->id() === $id) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri saat sedang masuk.');
        }

        try {
            $this->userService->deleteUser($id);
        } catch (\DomainException $e) {
            // Menangkap penolakan jika akun memiliki riwayat transaksi
            return redirect()
                ->route('admin.users.index')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }
}
