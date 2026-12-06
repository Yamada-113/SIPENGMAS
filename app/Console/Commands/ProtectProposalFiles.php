<?php

namespace App\Console\Commands;

use App\Models\Proposal;
use App\Models\ProposalLampiran;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ProtectProposalFiles extends Command
{
    protected $signature = 'proposal:protect-files {--apply : Move public proposal files to private storage}';

    protected $description = 'Move existing proposal files from public to private storage';

    private array $migratedPaths = [];

    private int $failures = 0;

    public function handle(): int
    {
        $local = Storage::disk('local');
        $public = Storage::disk('public');
        $apply = $this->option('apply');

        if (! $apply) {
            $this->warn('Dry run only. Add --apply to move files and remove public copies.');
        }

        Proposal::query()
            ->whereNotNull('file_proposal')
            ->orderBy('id')
            ->chunkById(100, function ($proposals) use ($local, $public, $apply): void {
                foreach ($proposals as $proposal) {
                    $oldPath = $proposal->file_proposal;
                    $this->migratePath(
                        $oldPath,
                        'proposal_files',
                        $local,
                        $public,
                        $apply,
                        function (string $newPath) use ($proposal, $oldPath, $public): void {
                            $proposal->forceFill([
                                'file_proposal' => $newPath,
                                'file_proposal_original_name' => $proposal->file_proposal_original_name
                                    ?: basename($oldPath),
                                'file_proposal_size' => $proposal->file_proposal_size
                                    ?? $public->size($oldPath),
                                'file_proposal_mime_type' => $proposal->file_proposal_mime_type
                                    ?: $public->mimeType($oldPath),
                            ])->saveOrFail();
                        },
                        function () use ($proposal, $oldPath): void {
                            $proposal->forceFill(['file_proposal' => $oldPath])->saveOrFail();
                        }
                    );
                }
            });

        ProposalLampiran::query()
            ->whereNotNull('file_path')
            ->orderBy('id')
            ->chunkById(100, function ($documents) use ($local, $public, $apply): void {
                foreach ($documents as $document) {
                    $oldPath = $document->file_path;
                    $this->migratePath(
                        $oldPath,
                        'lampiran',
                        $local,
                        $public,
                        $apply,
                        function (string $newPath) use ($document): void {
                            $document->file_path = $newPath;
                            $document->saveOrFail();
                        },
                        function () use ($document, $oldPath): void {
                            $document->file_path = $oldPath;
                            $document->saveOrFail();
                        }
                    );
                }
            });

        if ($this->failures > 0) {
            $this->error("Completed with {$this->failures} file(s) that need attention.");

            return self::FAILURE;
        }

        $this->info($apply ? 'Proposal files are now stored privately.' : 'Dry run completed.');

        return self::SUCCESS;
    }

    private function migratePath(
        string $oldPath,
        string $directory,
        $local,
        $public,
        bool $apply,
        callable $update,
        callable $rollback
    ): void {
        if (isset($this->migratedPaths[$oldPath])) {
            if ($apply) {
                $update($this->migratedPaths[$oldPath]);
            }

            return;
        }

        $hasPublicCopy = $public->exists($oldPath);
        $hasPrivateCopy = $local->exists($oldPath);

        if (! $hasPublicCopy && $hasPrivateCopy) {
            $this->line("Already private: {$oldPath}");

            return;
        }

        if (! $hasPublicCopy) {
            $this->error("Missing file on both disks: {$oldPath}");
            $this->failures++;

            return;
        }

        if (! $apply) {
            $this->line("Would move: {$oldPath}");

            return;
        }

        if ($hasPrivateCopy) {
            if (! $public->delete($oldPath)) {
                $this->error("Could not remove public copy: {$oldPath}");
                $this->failures++;

                return;
            }

            $this->line("Removed duplicate public copy: {$oldPath}");

            return;
        }

        $extension = strtolower(pathinfo($oldPath, PATHINFO_EXTENSION));
        $extension = preg_match('/^[a-z0-9]{1,10}$/', $extension) ? '.'.$extension : '';
        $newPath = $directory.'/'.Str::random(40).$extension;
        $stream = $public->readStream($oldPath);

        if (! is_resource($stream)) {
            $this->error("Could not read public file: {$oldPath}");
            $this->failures++;

            return;
        }

        try {
            if (! $local->writeStream($newPath, $stream)) {
                $local->delete($newPath);
                $this->error("Could not write private file for: {$oldPath}");
                $this->failures++;

                return;
            }
        } finally {
            fclose($stream);
        }

        try {
            $update($newPath);
        } catch (Throwable $exception) {
            $local->delete($newPath);
            throw $exception;
        }

        if (! $public->delete($oldPath)) {
            $rollback();
            $local->delete($newPath);
            throw new RuntimeException("Could not remove public copy: {$oldPath}");
        }

        $this->migratedPaths[$oldPath] = $newPath;
        $this->line("Moved to private storage: {$oldPath}");
    }
}
