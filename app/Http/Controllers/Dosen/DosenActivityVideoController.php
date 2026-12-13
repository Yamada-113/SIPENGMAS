<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DosenActivityVideoController extends Controller
{
    /**
     * Tautan video Google Drive kegiatan Pengabdian.
     */
    private const ALLOWED_HOST = 'drive.google.com';

    public function update(Request $request, Proposal $proposal)
    {
        abort_unless($request->user()->can('updateActivityVideo', $proposal), 403);

        $validated = $request->validate([
            'video_url' => [
                'nullable',
                'string',
                'max:2048',
                'url:https',
                $this->googleDriveHostRule(),
            ],
        ], [
            'video_url.string' => 'Tautan video tidak valid.',
            'video_url.max' => 'Tautan video maksimal 2048 karakter.',
            'video_url.url' => 'Tautan video harus berupa URL https yang valid.',
        ]);

        $this->ensureProposalCanReceiveActivityVideo($proposal);

        $proposal->update([
            'video_url' => $validated['video_url'] ?? null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'video_url' => $proposal->video_url,
            ]);
        }

        return back()->with('success', 'Tautan video kegiatan berhasil disimpan.');
    }

    /**
     * Host harus persis drive.google.com, bukan subdomain atau domain lain.
     */
    private function googleDriveHostRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }

            $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));
            if ($host !== self::ALLOWED_HOST) {
                $fail('Tautan video harus menggunakan domain drive.google.com.');
            }
        };
    }

    /**
     * Video kegiatan hanya untuk proposal Pengabdian yang sudah Didanai.
     */
    private function ensureProposalCanReceiveActivityVideo(Proposal $proposal): void
    {
        if ($proposal->kategori !== 'Pengabdian') {
            throw ValidationException::withMessages([
                'video_url' => 'Tautan video hanya dapat disimpan untuk proposal Pengabdian.',
            ]);
        }

        if ($proposal->status_keputusan !== 'Didanai') {
            throw ValidationException::withMessages([
                'video_url' => 'Tautan video hanya dapat disimpan untuk proposal yang sudah Didanai.',
            ]);
        }
    }
}
