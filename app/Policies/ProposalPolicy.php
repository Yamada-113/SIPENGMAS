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
            || $proposal->user_id === $user->id;
    }

    /**
     * Pemilik proposal, penanggung jawab aktif, Admin, dan Wakil Dekan
     * yang boleh mengunduh lembar pengesahan.
     */
    public function downloadPengesahan(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id
            || $proposal->penanggung_jawab_id === $user->id
            || $user->role === 'Admin'
            || in_array($user->role, ['Wakil Dekan 3', 'Wakil Dekan Penelitian'], true);
    }

    /**
     * Pemilik atau anggota dosen/mahasiswa proposal boleh mengelola laporan kemajuan.
     */
    public function uploadProgressReport(User $user, Proposal $proposal): bool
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

    public function downloadProgressReport(User $user, Proposal $proposal): bool
    {
        return $this->uploadProgressReport($user, $proposal);
    }
}
