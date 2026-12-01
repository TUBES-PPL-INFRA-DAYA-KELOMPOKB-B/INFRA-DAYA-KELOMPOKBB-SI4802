<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * [PBI-05 & PBI-04 / TC02-05, TC01-11] Handle incoming request untuk Role-Based Access Control (RBAC).
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // 1. Cek autentikasi: Pengguna harus login terlebih dahulu
        if (! $request->user()) {
            return redirect()->route('login');
        }

        // 2. [PBI-04 / TC01-11] Cek status aktivasi: Jika akun dinonaktifkan (is_active = 0), logout otomatis
        if (! $request->user()->fresh()?->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda sedang dinonaktifkan oleh administrator.',
            ]);
        }

        // 3. [PBI-05 / TC02-05] Cek hak akses peran (RBAC): Lempar HTTP 403 jika role tidak sesuai
        if (! in_array($request->user()->role, $roles)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Akses ditolak. Anda tidak memiliki hak akses yang diperlukan.',
                ], 403);
            }

            abort(403, 'Akses ditolak. Anda tidak memiliki hak akses untuk halaman ini.');
        }

        return $next($request);
    }
}
