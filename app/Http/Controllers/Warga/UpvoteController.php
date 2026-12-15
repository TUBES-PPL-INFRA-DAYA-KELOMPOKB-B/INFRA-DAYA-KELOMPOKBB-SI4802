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
            fn () => $this->upvoteService->upvote($id, $request->user()),
            true,
            [
                'success' => 'Upvote berhasil diberikan. Terima kasih atas dukungan Anda!',
                'log' => 'Gagal memproses upvote laporan',
                'error' => 'Terjadi gangguan penyimpanan saat memproses upvote. Jumlah dukungan tetap aman.',
            ]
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
            fn () => $this->upvoteService->cancelUpvote($id, $request->user()),
            false,
            [
                'success' => 'Upvote pada laporan berhasil dibatalkan.',
                'log' => 'Gagal membatalkan upvote laporan',
                'error' => 'Terjadi gangguan penyimpanan saat membatalkan upvote.',
            ]
        );
    }

    /**
     * @param  array{success: string, log: string, error: string}  $messages
     */
    private function executeUpvoteAction(
        Request $request,
        int $id,
        callable $action,
        bool $isStore,
        array $messages
    ): JsonResponse|RedirectResponse {
        try {
            $result = $action();

            if ($request->expectsJson()) {
                $payload = [
                    'success' => true,
                    'upvoted' => $isStore,
                    'upvotes_count' => $result['upvotes_count'],
                    'message' => $messages['success'],
                ];
                if ($isStore) {
                    $payload['can_cancel'] = $result['can_cancel'];
                }

                return response()->json($payload);
            }

            return back()->with('success', $messages['success']);
        } catch (ModelNotFoundException) {
            return $this->respondNotFound($request);
        } catch (HttpException $e) {
            return $this->respondHttpException($request, $id, $e, $isStore);
        } catch (Throwable $e) {
            Log::error($messages['log'], [
                'laporan_id' => $id,
                'user_id' => $request->user()?->id,
                'error' => $e->getMessage(),
            ]);

            return $this->respondUnexpectedError($request, $id, $messages['error']);
        }
    }

    private function respondNotFound(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Laporan tidak ditemukan atau tidak tersedia.',
            ], 404);
        }

        abort(404, 'Laporan tidak ditemukan.');
    }

    private function respondHttpException(
        Request $request,
        int $id,
        HttpException $e,
        bool $isStore
    ): JsonResponse|RedirectResponse {
        $currentCount = Upvote::where('laporan_id', $id)->count();

        if ($request->expectsJson()) {
            $payload = [
                'success' => false,
                'upvotes_count' => $currentCount,
                'message' => $e->getMessage(),
            ];
            if ($isStore) {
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

    private function respondUnexpectedError(
        Request $request,
        int $id,
        string $message
    ): JsonResponse|RedirectResponse {
        $currentCount = Upvote::where('laporan_id', $id)->count();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'upvotes_count' => $currentCount,
                'message' => $message,
            ], 500);
        }

        return back()->with('error', $message);
    }
}
