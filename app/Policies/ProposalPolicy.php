<?php

namespace App\Policies;

use App\Models\Proposal;
use App\Models\User;

class ProposalPolicy
{
    public function downloadFiles(User $user, Proposal $proposal): bool
    {
        return $user->role === 'Admin'
            || $user->role === 'Dosen Penanggung Jawab'
            || ($user->role === 'Dekan' && $proposal->skala_pelaksanaan === 'Prodi')
            || $this->isMember($user, $proposal);
    }

    /**
     * Detail proposal terpusat hanya untuk pemilik, anggota, penanggung jawab
     * aktif, dan Admin.
     */
    public function viewDetail(User $user, Proposal $proposal): bool
    {
        return $user->role === 'Admin'
            || $proposal->penanggung_jawab_id === $user->id
            || $this->isMember($user, $proposal);
    }

    /**
     * Detail dan unduhan kontrak memakai aturan akses yang sama dengan detail
     * proposal terpusat.
     */
    public function viewContract(User $user, Proposal $proposal): bool
    {
        return $this->viewDetail($user, $proposal);
    }

    /**
     * Detail bukti kegiatan memakai aturan akses yang sama dengan detail proposal.
     */
    public function viewEvidence(User $user, Proposal $proposal): bool
    {
        return $this->viewDetail($user, $proposal);
    }

    /**
     * Hasil evaluasi hanya untuk pemilik, penanggung jawab aktif, dan Admin.
     */
    public function viewEvaluation(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id
            || $proposal->penanggung_jawab_id === $user->id
            || $user->role === 'Admin';
    }

    /**
     * Pemilik proposal, penanggung jawab aktif, Admin, dan Wakil Dekan
     * yang boleh mengunduh lembar pengesahan.
     */
    public function downloadPengesahan(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id
            || ($user->role === 'Dosen Penanggung Jawab'
                && $proposal->penanggung_jawab_id === $user->id)
            || $user->role === 'Admin'
            || in_array($user->role, ['Wakil Dekan 3', 'Wakil Dekan Penelitian'], true);
    }

    /**
     * Pemilik atau anggota dosen/mahasiswa proposal boleh mengelola laporan kemajuan.
     */
    public function uploadProgressReport(User $user, Proposal $proposal): bool
    {
        return $this->isMember($user, $proposal);
    }

    public function downloadProgressReport(User $user, Proposal $proposal): bool
    {
        return $this->uploadProgressReport($user, $proposal);
    }

    /**
     * Pemilik, anggota dosen yang sudah disetujui, atau anggota mahasiswa.
     */
    private function isMember(User $user, Proposal $proposal): bool
    {
        if ($proposal->user_id === $user->id) {
            return true;
        }

        $nidn = trim((string) $user->nidn);
        if ($nidn !== '' && $proposal->anggotaDosen()
            ->where('nidn', $nidn)
            ->where('is_approved_dosen', 1)
            ->exists()) {
            return true;
        }

        $username = trim((string) $user->username);

        return $username !== '' && $proposal->anggotaMahasiswa()
            ->where('npm', $username)
            ->exists();
    }

    /**
     * Pemilik proposal boleh mengunggah dokumentasi kegiatan Pengabdian.
     */
    public function uploadActivityDocument(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id;
    }

    /**
     * Dokumentasi kegiatan hanya dapat diunduh oleh pemilik, penanggung jawab
     * aktif, dan Admin.
     */
    public function downloadActivityDocument(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id
            || $proposal->penanggung_jawab_id === $user->id
            || $user->role === 'Admin';
    }

    /**
     * Hanya pemilik proposal yang dapat menandai kegiatan sebagai selesai.
     */
    public function completeActivity(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id;
    }

    /**
     * Pemilik proposal boleh menyimpan tautan video kegiatan Pengabdian.
     */
    public function updateActivityVideo(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id;
    }

    /**
     * Pemilik proposal boleh mengelola luaran kegiatan (jurnal).
     */
    public function manageOutputs(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id;
    }

    /**
     * Pemilik proposal boleh mengelola tautan publikasi media massa.
     */
    public function manageMediaLinks(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id;
    }

    /**
     * Surat tugas hanya boleh diunggah oleh pemilik proposal.
     */
    public function uploadAssignmentLetter(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id;
    }

    /**
     * Surat tugas hanya boleh diunduh oleh pemilik, penanggung jawab aktif,
     * dan Admin.
     */
    public function downloadAssignmentLetter(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id
            || $proposal->penanggung_jawab_id === $user->id
            || $user->role === 'Admin';
    }

    /**
     * Hanya penanggung jawab yang sedang ditetapkan pada proposal yang boleh
     * menyimpan evaluasi kegiatan.
     */
    public function submitEvaluation(User $user, Proposal $proposal): bool
    {
        return $user->role === 'Dosen Penanggung Jawab'
            && $proposal->penanggung_jawab_id === $user->id;
    }

    /**
     * Hasil evaluasi hanya dapat dilihat pemilik, penanggung jawab aktif, dan Admin.
     */
    public function viewEvaluationResults(User $user, Proposal $proposal): bool
    {
        return $user->role === 'Admin'
            || $proposal->user_id === $user->id
            || ($user->role === 'Dosen Penanggung Jawab'
                && $proposal->penanggung_jawab_id === $user->id);
    }

    /**
     * Rekap pengumpulan luaran hanya untuk Admin dan penanggung jawab aktif.
     */
    public function viewOutputRecap(User $user, Proposal $proposal): bool
    {
        return $user->role === 'Admin'
            || ($user->role === 'Dosen Penanggung Jawab' && $proposal->penanggung_jawab_id === $user->id);
    }
}
