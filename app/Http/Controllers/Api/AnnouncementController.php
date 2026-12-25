<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnnouncementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'kategori' => ['sometimes', 'required', Rule::in(['Penelitian', 'Pengabdian'])],
            'aktif' => ['sometimes', 'boolean'],
        ]);
        $activeOnly = filter_var($validated['aktif'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $isAdmin = $request->user()->role === 'Admin';
        $today = today()->toDateString();

        $announcements = Announcement::query()
            ->with('proposalDeadline')
            ->when(
                isset($validated['kategori']),
                fn ($query) => $query->where('kategori', $validated['kategori'])
            )
            ->when(
                $activeOnly,
                fn ($query) => $query
                    ->where('is_published', true)
                    ->where('tanggal_buka', '<=', $today)
                    ->where('tanggal_tutup', '>=', $today)
            )
            ->when(
                ! $activeOnly && ! $isAdmin,
                fn ($query) => $query->where('is_published', true)
            )
            ->latest()
            ->paginate($validated['per_page'] ?? 20)
            ->through(fn (Announcement $announcement): array => $this->present($announcement));

        return response()->json($announcements);
    }

    public function show(Request $request, Announcement $announcement): JsonResponse
    {
        $this->ensureVisible($request, $announcement);

        return response()->json(['data' => $this->present($announcement)]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'kategori' => ['required', Rule::in(['Penelitian', 'Pengabdian'])],
            'tanggal_buka' => ['required', 'date_format:Y-m-d'],
            'tanggal_tutup' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_buka'],
            'attachment' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'is_published' => ['required', 'boolean'],
        ]);

        $announcement = Announcement::create([
            'title' => $validated['title'],
            'content' => $validated['content'],
            'kategori' => $validated['kategori'],
            'tanggal_buka' => $validated['tanggal_buka'],
            'tanggal_tutup' => $validated['tanggal_tutup'],
            'attachment_path' => $this->storeAttachment($validated['attachment']),
            'is_published' => $validated['is_published'],
        ]);

        return response()->json(['data' => $this->present($announcement)], 201);
    }

    public function update(Request $request, Announcement $announcement): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'content' => ['sometimes', 'required', 'string'],
            'kategori' => ['sometimes', 'required', Rule::in(['Penelitian', 'Pengabdian'])],
            'tanggal_buka' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'tanggal_tutup' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'attachment' => ['sometimes', 'required', 'file', 'mimes:pdf', 'max:5120'],
            'is_published' => ['sometimes', 'boolean'],
        ]);
        $tanggalBuka = $validated['tanggal_buka'] ?? $announcement->tanggal_buka?->format('Y-m-d');
        $tanggalTutup = $validated['tanggal_tutup'] ?? $announcement->tanggal_tutup?->format('Y-m-d');

        if ($tanggalBuka && $tanggalTutup && $tanggalTutup < $tanggalBuka) {
            throw ValidationException::withMessages([
                'tanggal_tutup' => 'Tanggal tutup harus sama dengan atau setelah tanggal buka.',
            ]);
        }

        $oldAttachmentPath = $announcement->attachment_path;
        $updates = [
            'title' => $validated['title'] ?? $announcement->title,
            'content' => $validated['content'] ?? $announcement->content,
            'kategori' => $validated['kategori'] ?? $announcement->kategori,
            'tanggal_buka' => $tanggalBuka,
            'tanggal_tutup' => $tanggalTutup,
            'is_published' => $validated['is_published'] ?? $announcement->is_published,
        ];

        if (isset($validated['attachment'])) {
            $updates['attachment_path'] = $this->storeAttachment($validated['attachment']);
        }

        $announcement->update($updates);

        if (isset($updates['attachment_path']) && $updates['attachment_path'] !== $oldAttachmentPath) {
            Storage::disk('local')->delete($oldAttachmentPath);
        }

        return response()->json(['data' => $this->present($announcement->refresh())]);
    }

    public function destroy(Announcement $announcement): JsonResponse
    {
        $attachmentPath = $announcement->attachment_path;
        $announcement->delete();
        Storage::disk('local')->delete($attachmentPath);

        return response()->json(null, 204);
    }

    public function download(Request $request, Announcement $announcement): StreamedResponse
    {
        $this->ensureVisible($request, $announcement);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($announcement->attachment_path), 404);

        $filename = Str::slug($announcement->title).'.pdf';

        return $disk->download($announcement->attachment_path, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function ensureVisible(Request $request, Announcement $announcement): void
    {
        abort_unless($announcement->is_published || $request->user()->role === 'Admin', 404);
    }

    private function present(Announcement $announcement): array
    {
        return [
            'id' => $announcement->id,
            'title' => $announcement->title,
            'content' => $announcement->content,
            'kategori' => $announcement->kategori,
            'tanggal_buka' => $announcement->tanggal_buka?->format('Y-m-d'),
            'tanggal_tutup' => $announcement->tanggal_tutup?->format('Y-m-d'),
            'tenggat_pengajuan' => $announcement->proposalDeadline?->deadline_date?->toDateString(),
            'is_published' => $announcement->is_published,
            'attachment_url' => route('api.announcements.download', $announcement),
            'created_at' => $announcement->created_at,
            'updated_at' => $announcement->updated_at,
        ];
    }

    private function storeAttachment(UploadedFile $attachment): string
    {
        $path = $attachment->store('announcements', 'local');

        if (! is_string($path)) {
            throw new RuntimeException('Gagal menyimpan lampiran pengumuman.');
        }

        return $path;
    }
}
