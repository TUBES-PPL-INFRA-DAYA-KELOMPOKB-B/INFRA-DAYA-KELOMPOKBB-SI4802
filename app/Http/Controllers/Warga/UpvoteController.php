<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Models\Upvote;
use App\Services\UpvoteService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class UpvoteController extends Controller
{
    public function __construct(
        protected UpvoteService $upvoteService
    ) {}

    /**
     * Memberikan upvote pada laporan kerusakan infrastruktur (PBI-40).
     */
    public function store(Request $request, int $id): JsonResponse|RedirectResponse
    {
        try {
            $result = $this->upvoteService->upvote($id, $request->user());

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'upvoted' => true,
                    'upvotes_count' => $result['upvotes_count'],
                    'can_cancel' => $result['can_cancel'],
                    'message' => 'Upvote berhasil diberikan. Terima kasih atas dukungan Anda!',
                ]);
            }

            return back()->with('success', 'Upvote berhasil diberikan. Terima kasih atas dukungan Anda!');
        } catch (ModelNotFoundException) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Laporan tidak ditemukan atau tidak tersedia.',
                ], 404);
            }

            abort(404, 'Laporan tidak ditemukan.');
        } catch (HttpException $e) {
            $currentCount = Upvote::where('laporan_id', $id)->count();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'already_upvoted' => $e->getStatusCode() === 409,
                    'upvotes_count' => $currentCount,
                    'can_cancel' => (bool) config('infradaya.upvote.allow_cancel', true),
                    'message' => $e->getMessage(),
                ], $e->getStatusCode());
            }

            if ($e->getStatusCode() === 403) {
                abort(403, $e->getMessage());
            }

            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            Log::error('Gagal memproses upvote laporan', [
                'laporan_id' => $id,
                'user_id' => $request->user()?->id,
                'error' => $e->getMessage(),
            ]);

            $currentCount = Upvote::where('laporan_id', $id)->count();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'upvotes_count' => $currentCount,
                    'message' => 'Terjadi gangguan penyimpanan saat memproses upvote. Jumlah dukungan tetap aman.',
                ], 500);
            }

            return back()->with('error', 'Terjadi gangguan penyimpanan saat memproses upvote. Jumlah dukungan tetap aman.');
        }
    }

    /**
     * Membatalkan upvote yang sebelumnya diberikan oleh warga (PBI-40 / FR-40-04).
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        try {
            $result = $this->upvoteService->cancelUpvote($id, $request->user());

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'upvoted' => false,
                    'upvotes_count' => $result['upvotes_count'],
                    'message' => 'Upvote pada laporan berhasil dibatalkan.',
                ]);
            }

            return back()->with('success', 'Upvote pada laporan berhasil dibatalkan.');
        } catch (ModelNotFoundException) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Laporan tidak ditemukan atau tidak tersedia.',
                ], 404);
            }

            abort(404, 'Laporan tidak ditemukan.');
        } catch (HttpException $e) {
            $currentCount = Upvote::where('laporan_id', $id)->count();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'upvotes_count' => $currentCount,
                    'message' => $e->getMessage(),
                ], $e->getStatusCode());
            }

            if ($e->getStatusCode() === 403) {
                abort(403, $e->getMessage());
            }

            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            Log::error('Gagal membatalkan upvote laporan', [
                'laporan_id' => $id,
                'user_id' => $request->user()?->id,
                'error' => $e->getMessage(),
            ]);

            $currentCount = Upvote::where('laporan_id', $id)->count();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'upvotes_count' => $currentCount,
                    'message' => 'Terjadi gangguan penyimpanan saat membatalkan upvote.',
                ], 500);
            }

            return back()->with('error', 'Terjadi gangguan penyimpanan saat membatalkan upvote.');
        }
    }
}
