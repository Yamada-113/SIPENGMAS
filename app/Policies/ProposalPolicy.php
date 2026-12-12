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
     * Hanya pemilik proposal yang boleh mengunggah laporan kemajuan.
     */
    public function uploadProgressReport(User $user, Proposal $proposal): bool
    {
        return $proposal->user_id === $user->id;
    }
}
