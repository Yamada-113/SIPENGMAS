<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\PublikasiDosen;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PublikasiDosenController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $targetUserId = (int) $user->id;

        if ($request->filled('user_id')) {
            $requested = (int) $request->input('user_id');
            if ($requested !== (int) $user->id) {
                abort_unless($this->isAdmin($user), 403);
                $targetUserId = $requested;
            }
        }

        $items = PublikasiDosen::query()
            ->where('user_id', $targetUserId)
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $items,
            'total' => $items->count(),
        ]);
    }

    public function show(Request $request, PublikasiDosen $publikasiDosen): JsonResponse
    {
        $this->authorizeOwnerOrAdmin($request, $publikasiDosen);

        return response()->json(['data' => $publikasiDosen]);
    }

    public function update(Request $request, PublikasiDosen $publikasiDosen): JsonResponse
    {
        $this->authorizeOwnerOrAdmin($request, $publikasiDosen);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'authors' => ['nullable', 'string'],
            'venue' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'doi' => ['nullable', 'string', 'max:255'],
            'url' => ['nullable', 'url', 'max:2048'],
        ]);

        // Hash/external_id sengaja tidak diubah agar sinkronisasi berikutnya
        // tetap mengenali record ini dan melewatinya karena is_verified.
        $publikasiDosen->fill($validated);
        $publikasiDosen->is_verified = true;
        $publikasiDosen->verified_at = Carbon::now();
        $publikasiDosen->source = 'manual';
        $publikasiDosen->save();

        return response()->json([
            'message' => 'Publikasi berhasil diverifikasi.',
            'data' => $publikasiDosen->fresh(),
        ]);
    }

    private function authorizeOwnerOrAdmin(Request $request, PublikasiDosen $publikasi): void
    {
        $user = $request->user();

        abort_unless(
            (int) $publikasi->user_id === (int) $user->id || $this->isAdmin($user),
            403
        );
    }

    private function isAdmin($user): bool
    {
        $role = $user?->exists
            ? \App\Models\User::query()->whereKey($user->getKey())->value('role')
            : $user?->role;

        return $role === 'Admin';
    }
}
