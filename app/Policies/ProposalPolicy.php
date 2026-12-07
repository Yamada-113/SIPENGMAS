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
}
