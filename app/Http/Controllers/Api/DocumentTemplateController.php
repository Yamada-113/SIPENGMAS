<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentTemplateController extends Controller
{
    private const DISKS = ['local', 'public'];

    private const DIRECTORIES = [
        'templates',
        'template',
        'templat',
        'template-dokumen',
        'document-templates',
    ];

    public function index(): JsonResponse
    {
        $items = $this->availableTemplates()
            ->map(fn (array $template): array => [
                'id' => $template['name'],
                'nama' => $template['name'],
                'name' => $template['name'],
                'judul' => pathinfo($template['name'], PATHINFO_FILENAME),
                'title' => pathinfo($template['name'], PATHINFO_FILENAME),
                'file' => $template['name'],
                'filename' => $template['name'],
                'extension' => pathinfo($template['name'], PATHINFO_EXTENSION),
                'size' => $template['size'],
                'ukuran' => $template['size'],
                'download_url' => route('api.templates.download', ['filename' => $template['name']]),
                'url' => route('api.templates.download', ['filename' => $template['name']]),
            ])
            ->values();

        $empty = $items->isEmpty();
        $message = $empty ? 'Belum ada templat dokumen yang tersedia.' : null;

        return response()->json([
            'data' => $items,
            'total' => $items->count(),
            'count' => $items->count(),
            'empty' => $empty,
            'message' => $message,
            'keterangan' => $message,
        ]);
    }

    public function download(string $filename): StreamedResponse|JsonResponse
    {
        $filename = $this->safeFilename($filename);
        if ($filename === null) {
            return response()->json(['message' => 'Nama berkas templat tidak valid.'], 404);
        }

        $location = $this->locateTemplate($filename);
        if ($location === null) {
            return response()->json(['message' => 'Berkas templat tidak ditemukan.'], 404);
        }

        [$diskName, $path] = $location;
        $disk = Storage::disk($diskName);

        if (! $disk->exists($path)) {
            return response()->json(['message' => 'Berkas templat tidak ditemukan.'], 404);
        }

        return $disk->download($path, $filename, [
            'Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function availableTemplates(): Collection
    {
        $items = collect();

        foreach (self::DISKS as $diskName) {
            $disk = Storage::disk($diskName);

            foreach (self::DIRECTORIES as $directory) {
                if (! $disk->directoryExists($directory)) {
                    continue;
                }

                foreach ($disk->files($directory) as $path) {
                    $name = basename(str_replace('\\', '/', $path));

                    if ($name === '' || str_starts_with($name, '.') || $items->has($name)) {
                        continue;
                    }

                    $items->put($name, [
                        'disk' => $diskName,
                        'path' => $path,
                        'name' => $name,
                        'size' => $disk->size($path),
                    ]);
                }
            }
        }

        return $items->sortBy('name')->values();
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function locateTemplate(string $filename): ?array
    {
        foreach (self::DISKS as $diskName) {
            $disk = Storage::disk($diskName);

            foreach (self::DIRECTORIES as $directory) {
                $path = $directory.'/'.$filename;

                if ($disk->exists($path)) {
                    return [$diskName, $path];
                }
            }
        }

        return null;
    }

    private function safeFilename(string $filename): ?string
    {
        $filename = rawurldecode($filename);

        if ($filename === '' || $filename === '.' || $filename === '..') {
            return null;
        }

        if (str_contains($filename, "\0") || str_contains($filename, '..')) {
            return null;
        }

        if (str_contains($filename, '/') || str_contains($filename, '\\')) {
            return null;
        }

        if (basename($filename) !== $filename) {
            return null;
        }

        return $filename;
    }
}
