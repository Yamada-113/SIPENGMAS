<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\ActivityDocument;
use App\Models\Proposal;
use App\Support\PdfSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DosenActivityDocumentController extends Controller
{
    /**
     * Batas ukuran setiap berkas dokumentasi dalam kilobyte (5 MB).
     */
    private const MAX_FILE_SIZE_KB = 5120;

    /**
     * Format berkas dokumentasi kegiatan yang diperbolehkan.
     */
    private const ALLOWED_MIME_TYPES = 'image/jpeg,image/png,application/pdf';

    public function store(Request $request, Proposal $proposal)
    {
        abort_unless($request->user()->can('uploadActivityDocument', $proposal), 403);

        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => [
                'required',
                'file',
                'mimetypes:' . self::ALLOWED_MIME_TYPES,
                'mimes:jpg,jpeg,png,pdf',
                'max:' . self::MAX_FILE_SIZE_KB,
            ],
        ], [
            'files.required' => 'Dokumentasi kegiatan wajib dipilih.',
            'files.array' => 'Dokumentasi kegiatan tidak valid.',
            'files.min' => 'Pilih minimal satu berkas dokumentasi kegiatan.',
            'files.*.required' => 'Berkas dokumentasi kegiatan wajib dipilih.',
            'files.*.file' => 'Berkas dokumentasi kegiatan tidak valid.',
            'files.*.mimetypes' => 'Dokumentasi kegiatan harus berupa JPG, PNG, atau PDF yang valid.',
            'files.*.mimes' => 'Dokumentasi kegiatan harus berformat JPG, PNG, atau PDF.',
            'files.*.max' => 'Ukuran setiap berkas dokumentasi maksimal 5 MB.',
        ]);

        $this->ensureProposalCanReceiveActivityDocument($proposal);
        $this->ensurePdfFilesAreValid($validated['files']);

        $storedPaths = [];

        try {
            $documents = DB::transaction(function () use ($request, $proposal, $validated, &$storedPaths) {
                $lockedProposal = Proposal::query()->lockForUpdate()->findOrFail($proposal->id);
                abort_unless($request->user()->can('uploadActivityDocument', $lockedProposal), 403);
                $this->ensureProposalCanReceiveActivityDocument($lockedProposal);
                $documents = [];

                foreach ($validated['files'] as $file) {
                    $storedPath = $file->store("activity-documents/{$lockedProposal->id}", 'local');
                    if ($storedPath === false) {
                        throw ValidationException::withMessages([
                            'files' => 'Dokumentasi kegiatan gagal disimpan.',
                        ]);
                    }

                    $storedPaths[] = $storedPath;

                    $documents[] = $lockedProposal->activityDocuments()->create([
                        'uploaded_by' => $request->user()->id,
                        'original_name' => $this->sanitizeOriginalName($file->getClientOriginalName()),
                        'file_path' => $storedPath,
                        'file_size' => $file->getSize(),
                        'mime_type' => $file->getMimeType(),
                    ]);
                }

                return $documents;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'documents' => collect($documents)->map(fn ($document) => [
                    'id' => $document->id,
                    'original_name' => $document->original_name,
                    'file_size' => $document->file_size,
                    'mime_type' => $document->mime_type,
                ])->all(),
            ], 201);
        }

        return back()->with('success', 'Dokumentasi kegiatan berhasil diunggah.');
    }

    public function download(
        Request $request,
        Proposal $proposal,
        ActivityDocument $document
    ): StreamedResponse {
        abort_unless($request->user()->can('downloadActivityDocument', $proposal), 403);
        abort_unless($document->proposal_id === $proposal->id, 403);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->file_path), 404);

        $filename = basename(str_replace('\\', '/', $document->original_name));
        $filename = preg_replace('/[\x00-\x1F\x7F]/', '', $filename) ?: 'dokumentasi-kegiatan';

        return $disk->response($document->file_path, $filename, [
            'Content-Type' => $document->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'attachment');
    }

    public function complete(Request $request, Proposal $proposal)
    {
        abort_unless($request->user()->can('completeActivity', $proposal), 403);

        DB::transaction(function () use ($request, $proposal): void {
            $lockedProposal = Proposal::query()->lockForUpdate()->findOrFail($proposal->id);
            abort_unless($request->user()->can('completeActivity', $lockedProposal), 403);
            $this->ensureProposalCanReceiveActivityDocument($lockedProposal, 'activity_completion');

            if (! $lockedProposal->hasActivityDocumentation()) {
                throw ValidationException::withMessages([
                    'activity_completion' => 'Unggah minimal satu berkas dokumentasi sebelum menandai kegiatan selesai.',
                ]);
            }

            $lockedProposal->update([
                'activity_completed_at' => $lockedProposal->activity_completed_at ?? now(),
            ]);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'activity_completed_at' => $proposal->fresh()->activity_completed_at,
            ]);
        }

        return back()->with('success', 'Kegiatan berhasil ditandai selesai.');
    }

    /**
     * Hanya proposal Pengabdian yang sudah Didanai yang boleh menerima dokumentasi.
     */
    private function ensureProposalCanReceiveActivityDocument(Proposal $proposal, string $field = 'files'): void
    {
        if ($proposal->kategori !== 'Pengabdian') {
            throw ValidationException::withMessages([
                $field => $field === 'files'
                    ? 'Dokumentasi kegiatan hanya dapat diunggah untuk proposal Pengabdian.'
                    : 'Kegiatan yang dapat ditandai selesai hanya proposal Pengabdian.',
            ]);
        }

        if ($proposal->status_keputusan !== 'Didanai') {
            throw ValidationException::withMessages([
                $field => $field === 'files'
                    ? 'Dokumentasi kegiatan hanya dapat diunggah untuk proposal yang sudah Didanai.'
                    : 'Kegiatan hanya dapat ditandai selesai setelah proposal Didanai.',
            ]);
        }
    }

    /**
     * Pastikan berkas PDF benar-benar PDF, bukan hanya berekstensi .pdf.
     */
    private function ensurePdfFilesAreValid(array $files): void
    {
        foreach ($files as $file) {
            if ($file->getMimeType() === 'application/pdf' && ! PdfSignature::isValid($file)) {
                throw ValidationException::withMessages([
                    'files' => 'Berkas PDF dokumentasi kegiatan tidak valid.',
                ]);
            }
        }
    }

    private function sanitizeOriginalName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]/', '', $name) ?: 'dokumentasi-kegiatan';

        return mb_substr($name, 0, 255);
    }
}
