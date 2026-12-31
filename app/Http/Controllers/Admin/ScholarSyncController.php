<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SyncGoogleScholarJob;
use App\Models\PublicationSyncLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ScholarSyncController extends Controller
{
    public function trigger(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $userId = isset($validated['user_id']) ? (int) $validated['user_id'] : null;

        if ($userId !== null) {
            $target = User::query()->find($userId);
            if (! $target || blank($target->google_scholar_id)) {
                return response()->json([
                    'message' => 'Dosen tersebut belum memiliki Google Scholar ID.',
                    'errors' => ['user_id' => ['Dosen tersebut belum memiliki Google Scholar ID.']],
                ], 422);
            }
        }

        $key = 'scholar_sync_cooldown:' . ($userId !== null ? 'user_' . $userId : 'all');
        $cooldown = (int) config('services.google_scholar.sync_cooldown', 300);

        if ($cooldown > 0 && Cache::has($key)) {
            return response()->json([
                'message' => 'Sinkronisasi baru saja dijalankan. Coba lagi nanti.',
            ], 429);
        }

        if ($cooldown > 0) {
            Cache::put($key, true, now()->addSeconds($cooldown));
        }

        SyncGoogleScholarJob::dispatch($userId, 'manual', $request->user()->id);

        return response()->json([
            'message' => $userId !== null
                ? 'Sinkronisasi Google Scholar untuk dosen diproses.'
                : 'Sinkronisasi Google Scholar untuk semua dosen diproses.',
        ], 202);
    }

    public function logs(): JsonResponse
    {
        $logs = PublicationSyncLog::query()
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return response()->json([
            'data' => $logs,
            'total' => $logs->count(),
        ]);
    }
}
