<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Proposal;
use App\Support\PdfSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminContractController extends Controller
{
    public function store(Request $request, Proposal $proposal)
    {
        if ($proposal->status_progress !== 4 || $proposal->status_keputusan !== 'Didanai') {
            throw ValidationException::withMessages([
                'contract_file' => 'Dokumen kontrak hanya dapat diunggah pada proposal berstatus Didanai.',
            ]);
        }

        $validated = $request->validate([
            'contract_number' => ['required', 'string', 'max:255'],
            'contract_date' => ['required', 'date'],
            'contract_file' => [
                'required',
                'file',
                'mimetypes:application/pdf',
                'mimes:pdf',
                'max:10240',
            ],
        ], [
            'contract_number.required' => 'Nomor kontrak wajib diisi.',
            'contract_date.required' => 'Tanggal kontrak wajib diisi.',
            'contract_file.required' => 'Dokumen kontrak wajib diunggah.',
            'contract_file.mimetypes' => 'Dokumen kontrak harus berupa PDF yang valid.',
            'contract_file.mimes' => 'Dokumen kontrak harus berformat PDF.',
            'contract_file.max' => 'Ukuran dokumen kontrak maksimal 10 MB.',
        ]);

        $file = $request->file('contract_file');
        if (! $file || ! PdfSignature::isValid($file)) {
            throw ValidationException::withMessages([
                'contract_file' => 'Dokumen kontrak harus berupa PDF yang valid.',
            ]);
        }

        $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $originalName = preg_replace('/[\x00-\x1F\x7F]/', '', $originalName) ?: 'kontrak.pdf';
        $path = $file->store("contracts/{$proposal->id}", 'local');

        if (! $path) {
            throw ValidationException::withMessages([
                'contract_file' => 'Dokumen kontrak gagal disimpan.',
            ]);
        }

        $oldContract = $proposal->contract()->first();
        if ($oldContract) {
            Storage::disk('local')->delete($oldContract->file_path);
            $oldContract->delete();
        }

        Contract::create([
            'proposal_id' => $proposal->id,
            'contract_number' => $validated['contract_number'],
            'contract_date' => $validated['contract_date'],
            'file_path' => $path,
            'original_name' => mb_substr($originalName, 0, 255),
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'uploaded_by' => $request->user()->id,
        ]);

        return redirect()->back()->with('success', 'Dokumen kontrak berhasil diunggah.');
    }

    public function download(Proposal $proposal): StreamedResponse
    {
        $contract = $proposal->contract()->firstOrFail();
        $disk = Storage::disk('local');

        abort_unless($disk->exists($contract->file_path), 404);

        return $disk->download($contract->file_path, $contract->original_name, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
