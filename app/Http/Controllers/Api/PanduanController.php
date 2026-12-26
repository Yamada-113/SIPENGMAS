<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Panduan;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PanduanController extends Controller
{
    public function index(): JsonResponse
    {
        $items = Panduan::query()
            ->published()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Panduan $panduan): array => $this->present($panduan))
            ->values();

        $empty = $items->isEmpty();
        $message = $empty ? 'Belum ada panduan yang tersedia.' : null;

        return response()->json([
            'data' => $items,
            'total' => $items->count(),
            'count' => $items->count(),
            'empty' => $empty,
            'message' => $message,
            'keterangan' => $message,
        ]);
    }

    public function show(Panduan $panduan): JsonResponse
    {
        abort_unless($this->isVisible($panduan), 404);

        return response()->json(['data' => $this->present($panduan)]);
    }

    public function download(Panduan $panduan): StreamedResponse|JsonResponse
    {
        abort_unless($this->isVisible($panduan), 404);

        $filename = $this->safeFilename((string) $panduan->file);
        if ($filename === null) {
            return response()->json(['message' => 'Berkas panduan tidak ditemukan.'], 404);
        }

        $disk = Storage::disk('local');
        $path = 'panduan/'.$filename;

        if (! $disk->exists($path)) {
            return response()->json(['message' => 'Berkas panduan tidak ditemukan.'], 404);
        }

        return $disk->download($path, $filename, [
            'Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function isVisible(Panduan $panduan): bool
    {
        return (bool) ($panduan->is_published ?? true)
            && (bool) ($panduan->is_active ?? true);
    }

    private function safeFilename(string $filename): ?string
    {
        $filename = basename(str_replace('\\', '/', $filename));

        if ($filename === '' || $filename === '.' || $filename === '..') {
            return null;
        }

        if (str_contains($filename, "\0")) {
            return null;
        }

        return $filename;
    }

    private function present(Panduan $panduan): array
    {
        return [
            'id' => $panduan->id,
            'title' => $panduan->title,
            'judul' => $panduan->title,
            'file' => $panduan->file,
            'filename' => $panduan->file,
            'file_url' => route('api.panduan.download', $panduan),
            'download_url' => route('api.panduan.download', $panduan),
            'created_at' => $panduan->created_at,
            'updated_at' => $panduan->updated_at,
        ];
    }
}
