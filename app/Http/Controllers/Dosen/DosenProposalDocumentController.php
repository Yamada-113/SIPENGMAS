<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use App\Models\ProposalLampiran;
use App\Support\PdfSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class DosenProposalDocumentController extends Controller
{
    private const MAX_DOCUMENTS = 3;

    public function store(Request $request, Proposal $proposal)
    {
        $this->authorizeOwnerBeforeFinalDecision($request, $proposal);

        $validated = $request->validate([
            'file_document' => ['required', 'file', 'mimetypes:application/pdf', 'mimes:pdf', 'max:5120'],
            'judul' => ['nullable', 'string', 'max:255'],
        ], [
            'file_document.required' => 'Dokumen pendukung wajib dipilih.',
            'file_document.file' => 'Dokumen pendukung tidak valid.',
            'file_document.mimetypes' => 'Dokumen pendukung harus berupa PDF yang valid.',
            'file_document.mimes' => 'Format dokumen pendukung harus PDF.',
            'file_document.max' => 'Ukuran dokumen pendukung maksimal 5 MB.',
        ]);

        $file = $validated['file_document'];
        if (! PdfSignature::isValid($file)) {
            throw ValidationException::withMessages([
                'file_document' => 'Dokumen pendukung harus berupa PDF yang valid.',
            ]);
        }

        $storedPath = null;
        $document = null;

        try {
            $document = DB::transaction(function () use ($request, $proposal, $file, $validated, &$storedPath): ProposalLampiran {
                $lockedProposal = Proposal::query()->lockForUpdate()->findOrFail($proposal->id);
                $this->authorizeOwnerBeforeFinalDecision($request, $lockedProposal);
                $this->ensureMainProposalFileExists($lockedProposal);

                if ($lockedProposal->lampiran()->where('kategori', 'dokumen')->count() >= self::MAX_DOCUMENTS) {
                    throw ValidationException::withMessages([
                        'file_document' => ['Maksimal 3 dokumen pendukung dapat diunggah pada satu proposal.'],
                    ]);
                }

                $originalName = $this->sanitizeOriginalName($file->getClientOriginalName());
                $storedPath = $file->store('lampiran', 'local');
                if ($storedPath === false) {
                    throw new RuntimeException('Gagal menyimpan dokumen pendukung.');
                }

                return $lockedProposal->lampiran()->create([
                    'kategori' => 'dokumen',
                    'judul' => $validated['judul'] ?? $originalName,
                    'file_path' => $storedPath,
                ]);
            });
        } finally {
            if ($document === null && $storedPath !== null) {
                if (! Storage::disk('local')->delete($storedPath)) {
                    throw new RuntimeException('Gagal membersihkan dokumen pendukung yang tidak tersimpan.');
                }
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'document' => [
                    'id' => $document->id,
                    'original_name' => $document->judul,
                    'file_size' => $file->getSize(),
                ],
            ], 201);
        }

        return back()->with('success', 'Dokumen pendukung berhasil diunggah.');
    }

    public function destroy(Request $request, Proposal $proposal, ProposalLampiran $document)
    {
        DB::transaction(function () use ($request, $proposal, $document): void {
            $lockedProposal = Proposal::query()->lockForUpdate()->findOrFail($proposal->id);
            $this->authorizeOwnerBeforeFinalDecision($request, $lockedProposal);

            $ownedDocument = $lockedProposal->lampiran()
                ->where('kategori', 'dokumen')
                ->findOrFail($document->id);
            $disk = Storage::disk('local');
            if ($disk->exists($ownedDocument->file_path) && ! $disk->delete($ownedDocument->file_path)) {
                throw new RuntimeException('Gagal menghapus berkas dokumen pendukung.');
            }

            $ownedDocument->delete();
        });

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Dokumen pendukung berhasil dihapus.');
    }

    private function authorizeOwnerBeforeFinalDecision(Request $request, Proposal $proposal): void
    {
        abort_unless($proposal->user_id === $request->user()->id, 403);
        abort_unless($proposal->status_keputusan === null, 403);
    }

    private function ensureMainProposalFileExists(Proposal $proposal): void
    {
        $path = $proposal->file_proposal;
        $exists = $path && (
            Storage::disk('local')->exists($path)
            || Storage::disk('public')->exists($path)
        );

        if (! $exists) {
            throw ValidationException::withMessages([
                'file_document' => ['Unggah berkas proposal utama sebelum menambahkan dokumen pendukung.'],
            ]);
        }
    }

    private function sanitizeOriginalName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]/', '', $name) ?: 'dokumen.pdf';

        return mb_substr($name, 0, 255);
    }
}
