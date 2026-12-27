<?php

namespace App\Policies;

use App\Models\Proposal;
use App\Models\User;

class ProposalPolicy
{
    public function downloadFiles(User $user, Proposal $proposal): bool
    {
        return $user->role === 'Admin'
            || ($user->role === 'Dekan' && $proposal->skala_pelaksanaan === 'Prodi')
            || $this->isMember($user, $proposal);
    }

    /**
     * Detail proposal terpusat hanya untuk pemilik, anggota, dan Admin.
     */
    public function viewDetail(User $user, Proposal $proposal): bool
    {
        return $user->role === 'Admin'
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
     * Pemilik proposal, Admin, dan Wakil Dekan yang boleh mengunduh lembar pengesahan.
     */
    public function downloadPengesahan(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id
            || $user->role === 'Admin'
            || $user->role === 'Wakil Dekan 3';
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
     * Dokumentasi kegiatan hanya dapat diunduh oleh pemilik dan Admin.
     */
    public function downloadActivityDocument(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id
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
     * Pemilik proposal dan Admin boleh mengelola luaran kegiatan.
     */
    public function manageOutputs(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id
            || $user->role === 'Admin';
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
     * Surat tugas hanya boleh diunduh oleh pemilik dan Admin.
     */
    public function downloadAssignmentLetter(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id
            || $user->role === 'Admin';
    }

    /**
     * Rekap pengumpulan luaran hanya untuk Admin.
     */
    public function viewOutputRecap(User $user, Proposal $proposal): bool
    {
        return $user->role === 'Admin';
    }

    /**
     * Rekap proposal (Didanai dan Tidak Didanai) hanya untuk Admin dan Wakil Dekan.
     */
    public function viewProposalRecap(User $user): bool
    {
        return in_array($user->role, ['Admin', 'Wakil Dekan 3', 'Wakil Dekan'], true);
    }

    public function viewFundedProposalRecap(User $user): bool
    {
        return $this->viewProposalRecap($user);
    }

    public function viewUnfundedProposalRecap(User $user): bool
    {
        return $this->viewProposalRecap($user);
    }

    /**
     * Ringkasan capaian hanya untuk pemilik profil, Admin, dan Wakil Dekan.
     */
    public function viewRingkasanCapaian(User $user, User $target): bool
    {
        return $user->id === $target->id
            || in_array($user->role, ['Admin', 'Wakil Dekan 3', 'Wakil Dekan'], true);
    }

    /**
     * Agregat kinerja seluruh dosen hanya untuk Admin dan Wakil Dekan.
     */
    public function viewAgregatKinerja(User $user): bool
    {
        return in_array($user->role, ['Admin', 'Wakil Dekan 3', 'Wakil Dekan'], true);
    }

    /**
     * Status checklist kelengkapan proposal boleh dilihat oleh pemilik/anggota
     * proposal serta Admin/Reviewer/verifikator administrasi.
     */
    public function viewChecklist(User $user, Proposal $proposal): bool
    {
        return $this->verifyChecklist($user, $proposal)
            || $this->isMember($user, $proposal);
    }

    /**
     * Verifikasi checklist kelengkapan hanya untuk Admin/Reviewer (dan
     * verifikator administrasi Wakil Dekan 3).
     */
    public function verifyChecklist(User $user, Proposal $proposal): bool
    {
        return in_array($user->role, ['Admin', 'Reviewer', 'Wakil Dekan 3'], true);
    }

    public function viewScoring(User $user, Proposal $proposal): bool
    {
        return $this->verifyChecklist($user, $proposal)
            || $this->isMember($user, $proposal);
    }

    public function manageScoring(User $user, Proposal $proposal): bool
    {
        return $this->verifyChecklist($user, $proposal);
    }

    /**
     * Data historis per tahun hanya untuk Admin dan Wakil Dekan.
     */
    public function viewDataHistoris(User $user): bool
    {
        return in_array($user->role, ['Admin', 'Wakil Dekan 3', 'Wakil Dekan'], true);
    }
}
