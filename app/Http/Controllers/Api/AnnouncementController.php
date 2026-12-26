<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Deadline;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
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

    public function archive(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'kategori' => ['sometimes', 'required', Rule::in(['Penelitian', 'Pengabdian'])],
        ]);

        $today = today()->toDateString();

        $announcements = Announcement::query()
            ->with('proposalDeadline')
            ->where('is_published', true)
            ->whereNotNull('tanggal_tutup')
            ->where('tanggal_tutup', '<', $today)
            ->when(
                isset($validated['kategori']),
                fn ($query) => $query->where('kategori', $validated['kategori'])
            )
            ->orderByDesc('tanggal_tutup')
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 20)
            ->through(fn (Announcement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'judul' => $announcement->title,
                'content' => $announcement->content,
                'kategori' => $announcement->kategori,
                'tanggal_buka' => $announcement->tanggal_buka?->format('Y-m-d'),
                'tanggal_tutup' => $announcement->tanggal_tutup?->format('Y-m-d'),
                'tenggat_pengajuan' => $announcement->proposalDeadline?->deadline_date?->toDateString(),
                'status' => 'ditutup',
                'status_label' => 'Ditutup',
            ]);

        $empty = $announcements->total() === 0;
        $message = $empty ? 'Belum ada arsip call yang ditutup.' : null;

        return response()->json(array_merge($announcements->toArray(), [
            'message' => $message,
            'keterangan' => $message,
            'empty' => $empty,
        ]));
    }

    public function show(Request $request, Announcement $announcement): JsonResponse
    {
        $this->ensureVisible($request, $announcement);

        return response()->json(['data' => $this->present($announcement)]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->normalizeProposalDeadlineInput($request);
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'kategori' => ['required', Rule::in(['Penelitian', 'Pengabdian'])],
            'tanggal_buka' => ['required', 'date_format:Y-m-d'],
            'tanggal_tutup' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_buka'],
            'tenggat_pengajuan' => $this->proposalDeadlineRules($request->input('tanggal_buka')),
            'attachment' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'is_published' => ['required', 'boolean'],
        ], $this->proposalDeadlineMessages());

        $announcement = DB::transaction(function () use ($validated, $request): Announcement {
            $announcement = Announcement::create([
                'title' => $validated['title'],
                'content' => $validated['content'],
                'kategori' => $validated['kategori'],
                'tanggal_buka' => $validated['tanggal_buka'],
                'tanggal_tutup' => $validated['tanggal_tutup'],
                'attachment_path' => $this->storeAttachment($validated['attachment']),
                'is_published' => $validated['is_published'],
            ]);

            if (! empty($validated['tenggat_pengajuan'])) {
                $this->syncProposalDeadline($announcement, $validated['tenggat_pengajuan'], $request->user()->id);
            }

            return $announcement;
        });

        return response()->json(['data' => $this->present($announcement->refresh())], 201);
    }

    public function update(Request $request, Announcement $announcement): JsonResponse
    {
        $this->normalizeProposalDeadlineInput($request);
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'content' => ['sometimes', 'required', 'string'],
            'kategori' => ['sometimes', 'required', Rule::in(['Penelitian', 'Pengabdian'])],
            'tanggal_buka' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'tanggal_tutup' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'tenggat_pengajuan' => $this->proposalDeadlineRules(
                $request->input('tanggal_buka', $announcement->tanggal_buka?->format('Y-m-d'))
            ),
            'attachment' => ['sometimes', 'required', 'file', 'mimes:pdf', 'max:5120'],
            'is_published' => ['sometimes', 'boolean'],
        ], $this->proposalDeadlineMessages());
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

        DB::transaction(function () use ($announcement, $updates, $validated, $request): void {
            $announcement->update($updates);

            if (array_key_exists('tenggat_pengajuan', $validated)) {
                if (empty($validated['tenggat_pengajuan'])) {
                    Deadline::query()
                        ->where('type', Deadline::TYPE_PROPOSAL)
                        ->where('announcement_id', $announcement->id)
                        ->delete();
                } else {
                    $this->syncProposalDeadline($announcement, $validated['tenggat_pengajuan'], $request->user()->id);
                }
            }
        });

        if (isset($updates['attachment_path']) && $updates['attachment_path'] !== $oldAttachmentPath) {
            Storage::disk('local')->delete($oldAttachmentPath);
        }

        return response()->json(['data' => $this->present($announcement->refresh())]);
    }

    public function destroy(Announcement $announcement): JsonResponse
    {
        $attachmentPath = $announcement->attachment_path;

        DB::transaction(function () use ($announcement): void {
            Deadline::query()
                ->where('type', Deadline::TYPE_PROPOSAL)
                ->where('announcement_id', $announcement->id)
                ->delete();
            $announcement->delete();
        });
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

    private function normalizeProposalDeadlineInput(Request $request): void
    {
        if (! $request->exists('tenggat_pengajuan') && $request->exists('tengkat_pengajuan')) {
            $request->merge(['tenggat_pengajuan' => $request->input('tengkat_pengajuan')]);
        }
    }

    /**
     * @return array<int, string>
     */
    private function proposalDeadlineRules(?string $tanggalBuka): array
    {
        $rules = ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'];

        if ($tanggalBuka) {
            $rules[] = 'after_or_equal:'.$tanggalBuka;
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private function proposalDeadlineMessages(): array
    {
        return [
            'tenggat_pengajuan.date_format' => 'Tenggat pengajuan proposal harus berformat YYYY-MM-DD.',
            'tenggat_pengajuan.after_or_equal' => 'Tenggat pengajuan proposal tidak boleh sebelum hari ini atau sebelum tanggal buka pendaftaran.',
        ];
    }

    private function syncProposalDeadline(Announcement $announcement, string $deadlineDate, int $userId): Deadline
    {
        $deadline = Deadline::query()->firstOrNew([
            'type' => Deadline::TYPE_PROPOSAL,
            'announcement_id' => $announcement->id,
        ]);
        $deadline->deadline_date = $deadlineDate;
        $deadline->set_by = $userId;
        $deadline->save();

        return $deadline;
    }
}
