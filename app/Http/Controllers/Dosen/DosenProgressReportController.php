<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Support\PdfSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DosenProgressReportController extends Controller
{
    /**
     * Batas ukuran laporan kemajuan dalam kilobyte (10 MB).
     */
    private const MAX_FILE_SIZE_KB = 10240;

    public function store(Request $request, Proposal $proposal)
    {
        abort_unless($request->user()->can('uploadProgressReport', $proposal), 403);

        $validated = $request->validate([
            'file_laporan' => [
                'required',
                'file',
                'mimetypes:application/pdf',
                'mimes:pdf',
                'max:' . self::MAX_FILE_SIZE_KB,
            ],
        ], [
            'file_laporan.required' => 'Laporan kemajuan wajib dipilih.',
            'file_laporan.file' => 'Laporan kemajuan tidak valid.',
            'file_laporan.mimetypes' => 'Laporan kemajuan harus berupa PDF yang valid.',
            'file_laporan.mimes' => 'Laporan kemajuan harus berformat PDF.',
            'file_laporan.max' => 'Ukuran laporan kemajuan maksimal 10 MB.',
        ]);

        $this->ensureProposalCanReceiveProgressReport($proposal);

        $file = $validated['file_laporan'];
        if (! PdfSignature::isValid($file)) {
            throw ValidationException::withMessages([
                'file_laporan' => 'Laporan kemajuan harus berupa PDF yang valid.',
            ]);
        }

        $storedPath = $file->store("progress-reports/{$proposal->id}", 'local');
        if ($storedPath === false) {
            throw ValidationException::withMessages([
                'file_laporan' => 'Laporan kemajuan gagal disimpan.',
            ]);
        }

        try {
            $report = $proposal->progressReports()->create([
                'uploaded_by' => $request->user()->id,
                'original_name' => $this->sanitizeOriginalName($file->getClientOriginalName()),
                'file_path' => $storedPath,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPath);
            throw $exception;
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'report' => [
                    'id' => $report->id,
                    'original_name' => $report->original_name,
                    'file_size' => $report->file_size,
                ],
            ], 201);
        }

        return back()->with('success', 'Laporan kemajuan berhasil diunggah.');
    }

    public function download(Request $request, Proposal $proposal, int $report): StreamedResponse
    {
        abort_unless($request->user()->can('downloadProgressReport', $proposal), 403);

        $progressReport = $proposal->progressReports()->findOrFail($report);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($progressReport->file_path), 404);

        return $disk->download($progressReport->file_path, $progressReport->original_name, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Laporan kemajuan hanya untuk proposal Didanai yang sudah punya kontrak.
     */
    private function ensureProposalCanReceiveProgressReport(Proposal $proposal): void
    {
        $isFunded = (int) $proposal->status_progress === 4
            && $proposal->status_keputusan === 'Didanai';

        if (! $isFunded) {
            throw ValidationException::withMessages([
                'file_laporan' => 'Laporan kemajuan hanya dapat diunggah untuk proposal yang sudah Didanai.',
            ]);
        }

        if (! $proposal->contract) {
            throw ValidationException::withMessages([
                'file_laporan' => 'Laporan kemajuan hanya dapat diunggah setelah dokumen kontrak tersedia.',
            ]);
        }
    }

    private function sanitizeOriginalName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]/', '', $name) ?: 'laporan-kemajuan.pdf';

        return mb_substr($name, 0, 255);
    }
}
