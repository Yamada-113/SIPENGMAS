<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Support\PdfSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DosenAssignmentLetterController extends Controller
{
    /**
     * Batas ukuran surat tugas dalam kilobyte (5 MB).
     */
    private const MAX_FILE_SIZE_KB = 5120;

    public function store(Request $request, Proposal $proposal)
    {
        abort_unless($request->user()->can('uploadAssignmentLetter', $proposal), 403);

        $validated = $request->validate([
            'file_surat_tugas' => [
                'required',
                'file',
                'mimetypes:application/pdf',
                'mimes:pdf',
                'max:' . self::MAX_FILE_SIZE_KB,
            ],
        ], [
            'file_surat_tugas.required' => 'Surat tugas wajib dipilih.',
            'file_surat_tugas.file' => 'Surat tugas tidak valid.',
            'file_surat_tugas.mimetypes' => 'Surat tugas harus berupa PDF yang valid.',
            'file_surat_tugas.mimes' => 'Surat tugas harus berformat PDF.',
            'file_surat_tugas.max' => 'Ukuran surat tugas maksimal 5 MB.',
        ]);

        $this->ensureProposalCanReceiveAssignmentLetter($proposal);

        $file = $validated['file_surat_tugas'];
        if (! PdfSignature::isValid($file)) {
            throw ValidationException::withMessages([
                'file_surat_tugas' => 'Surat tugas harus berupa PDF yang valid.',
            ]);
        }

        $previousPath = $proposal->assignmentLetter?->file_path;

        $storedPath = $file->store("assignment-letters/{$proposal->id}", 'local');
        if ($storedPath === false) {
            throw ValidationException::withMessages([
                'file_surat_tugas' => 'Surat tugas gagal disimpan.',
            ]);
        }

        try {
            $letter = DB::transaction(function () use ($request, $proposal, $file, $storedPath) {
                return $proposal->assignmentLetter()->updateOrCreate(
                    [],
                    [
                        'uploaded_by' => $request->user()->id,
                        'original_name' => $this->sanitizeOriginalName($file->getClientOriginalName()),
                        'file_path' => $storedPath,
                        'file_size' => $file->getSize(),
                        'mime_type' => $file->getMimeType(),
                    ]
                );
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPath);
            throw $exception;
        }

        if ($previousPath && $previousPath !== $storedPath) {
            Storage::disk('local')->delete($previousPath);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'assignment_letter' => [
                    'id' => $letter->id,
                    'original_name' => $letter->original_name,
                    'file_size' => $letter->file_size,
                ],
            ], 201);
        }

        return back()->with('success', 'Surat tugas berhasil diunggah.');
    }

    public function download(Request $request, Proposal $proposal): StreamedResponse
    {
        abort_unless($request->user()->can('downloadAssignmentLetter', $proposal), 403);

        $letter = $proposal->assignmentLetter;
        abort_if($letter === null, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($letter->file_path), 404);

        return $disk->download($letter->file_path, $letter->original_name, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Surat tugas hanya dapat diunggah setelah dokumen kontrak tersedia.
     */
    private function ensureProposalCanReceiveAssignmentLetter(Proposal $proposal): void
    {
        if (! $proposal->contract) {
            throw ValidationException::withMessages([
                'file_surat_tugas' => 'Surat tugas hanya dapat diunggah setelah dokumen kontrak tersedia.',
            ]);
        }
    }

    private function sanitizeOriginalName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]/', '', $name) ?: 'surat-tugas.pdf';

        return mb_substr($name, 0, 255);
    }
}
