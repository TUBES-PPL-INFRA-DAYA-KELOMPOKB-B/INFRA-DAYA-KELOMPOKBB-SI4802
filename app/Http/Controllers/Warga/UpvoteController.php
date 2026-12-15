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
        return $this->executeUpvoteAction(
            $request,
            $id,
            function () use ($request, $id): array {
                $result = $this->upvoteService->upvote($id, $request->user());

                return [
                    'success' => true,
                    'upvoted' => true,
                    'upvotes_count' => $result['upvotes_count'],
                    'can_cancel' => $result['can_cancel'],
                    'message' => 'Upvote berhasil diberikan. Terima kasih atas dukungan Anda!',
                ];
            },
            includeConflictMeta: true,
            logContext: 'Gagal memproses upvote laporan',
            serverErrorMessage: 'Terjadi gangguan penyimpanan saat memproses upvote. Jumlah dukungan tetap aman.'
        );
    }

    /**
     * Membatalkan upvote yang sebelumnya diberikan oleh warga (PBI-40 / FR-40-04).
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        return $this->executeUpvoteAction(
            $request,
            $id,
            function () use ($request, $id): array {
                $result = $this->upvoteService->cancelUpvote($id, $request->user());

                return [
                    'success' => true,
                    'upvoted' => false,
                    'upvotes_count' => $result['upvotes_count'],
                    'message' => 'Upvote pada laporan berhasil dibatalkan.',
                ];
            },
            includeConflictMeta: false,
            logContext: 'Gagal membatalkan upvote laporan',
            serverErrorMessage: 'Terjadi gangguan penyimpanan saat membatalkan upvote.'
        );
    }

    protected function executeUpvoteAction(
        Request $request,
        int $id,
        callable $action,
        bool $includeConflictMeta,
        string $logContext,
        string $serverErrorMessage
    ): JsonResponse|RedirectResponse {
        try {
            $payload = $action();

            if ($request->expectsJson()) {
                return response()->json($payload);
            }

            return back()->with('success', $payload['message']);
        } catch (ModelNotFoundException) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Laporan tidak ditemukan atau tidak tersedia.',
                ], 404);
            }

            abort(404, 'Laporan tidak ditemukan.');
        } catch (HttpException $e) {
            return $this->handleUpvoteHttpException($request, $id, $e, $includeConflictMeta);
        } catch (Throwable $e) {
            Log::error($logContext, [
                'laporan_id' => $id,
                'user_id' => $request->user()?->id,
                'error' => $e->getMessage(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'upvotes_count' => Upvote::where('laporan_id', $id)->count(),
                    'message' => $serverErrorMessage,
                ], 500);
            }

            return back()->with('error', $serverErrorMessage);
        }
    }

    protected function handleUpvoteHttpException(
        Request $request,
        int $id,
        HttpException $e,
        bool $includeConflictMeta
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            $payload = [
                'success' => false,
                'upvotes_count' => Upvote::where('laporan_id', $id)->count(),
                'message' => $e->getMessage(),
            ];
            if ($includeConflictMeta) {
                $payload['already_upvoted'] = $e->getStatusCode() === 409;
                $payload['can_cancel'] = (bool) config('infradaya.upvote.allow_cancel', true);
            }

            return response()->json($payload, $e->getStatusCode());
        }

        if ($e->getStatusCode() === 403) {
            abort(403, $e->getMessage());
        }

        return back()->with('error', $e->getMessage());
    }
}
