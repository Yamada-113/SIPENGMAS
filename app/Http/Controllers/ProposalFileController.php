<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\ProposalLampiran;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProposalFileController extends Controller
{
    public function show(Request $request, Proposal $proposal): StreamedResponse
    {
        $this->authorizeFileDownload($request, $proposal, 'proposal');

        $path = $proposal->file_proposal;
        abort_if(! $path, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        $filename = $proposal->file_proposal_original_name ?: basename($path);
        $filename = basename(str_replace('\\', '/', $filename));
        $filename = preg_replace('/[\x00-\x1F\x7F]/', '', $filename) ?: basename($path);
        $mimeType = $proposal->file_proposal_mime_type ?: $disk->mimeType($path) ?: 'application/pdf';

        return $disk->response($path, $filename, [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'attachment');
    }

    public function showAttachment(
        Request $request,
        Proposal $proposal,
        ProposalLampiran $document
    ): StreamedResponse {
        $this->authorizeFileDownload($request, $proposal, 'attachment');
        if ($document->proposal_id !== $proposal->id) {
            $this->logDenied($request, $request->user(), $proposal, 'attachment');
            abort(403);
        }

        $path = $document->file_path;
        abort_if(! $path, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        $filename = basename(str_replace('\\', '/', $document->judul ?: $path));
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        if ($extension && ! pathinfo($filename, PATHINFO_EXTENSION)) {
            $filename .= '.'.$extension;
        }
        $filename = preg_replace('/[\x00-\x1F\x7F]/', '', $filename) ?: basename($path);

        return $disk->response($path, $filename, [
            'Content-Type' => $disk->mimeType($path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'attachment');
    }

    public function showContract(Request $request, Proposal $proposal): StreamedResponse
    {
        $this->authorizeFileDownload($request, $proposal, 'contract', 'viewContract');

        $contract = $proposal->contract()->firstOrFail();
        $path = $contract->file_path;
        abort_if(! $path, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        $filename = basename(str_replace('\\', '/', $contract->original_name ?: $path));
        $filename = preg_replace('/[\x00-\x1F\x7F]/', '', $filename) ?: basename($path);

        return $disk->response($path, $filename, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'attachment');
    }

    private function authorizeFileDownload(
        Request $request,
        Proposal $proposal,
        string $fileType,
        string $ability = 'downloadFiles'
    ): void {
        $user = $request->user();
        if ($user && $user->can($ability, $proposal)) {
            return;
        }

        $this->logDenied($request, $user, $proposal, $fileType);

        abort($user ? 403 : 401);
    }

    private function logDenied(
        Request $request,
        ?User $user,
        Proposal $proposal,
        string $fileType
    ): void {
        Log::warning('Proposal file access denied', [
            'user_id' => $user?->id,
            'proposal_id' => $proposal->id,
            'file_type' => $fileType,
            'attempted_at' => now()->toIso8601String(),
            'ip' => $request->ip(),
        ]);
    }
}
