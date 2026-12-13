<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Support\PdfSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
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
                $documents = [];

                foreach ($validated['files'] as $file) {
                    $storedPath = $file->store("activity-documents/{$proposal->id}", 'local');
                    if ($storedPath === false) {
                        throw ValidationException::withMessages([
                            'files' => 'Dokumentasi kegiatan gagal disimpan.',
                        ]);
                    }

                    $storedPaths[] = $storedPath;

                    $documents[] = $proposal->activityDocuments()->create([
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

    /**
     * Hanya proposal Pengabdian yang sudah Didanai yang boleh menerima dokumentasi.
     */
    private function ensureProposalCanReceiveActivityDocument(Proposal $proposal): void
    {
        if ($proposal->kategori !== 'Pengabdian') {
            throw ValidationException::withMessages([
                'files' => 'Dokumentasi kegiatan hanya dapat diunggah untuk proposal Pengabdian.',
            ]);
        }

        if ($proposal->status_keputusan !== 'Didanai') {
            throw ValidationException::withMessages([
                'files' => 'Dokumentasi kegiatan hanya dapat diunggah untuk proposal yang sudah Didanai.',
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
