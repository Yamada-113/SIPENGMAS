<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProposalPenanggungJawabHistory extends Model
{
    protected $table = 'proposal_penanggung_jawab_histories';

    protected $fillable = [
        'proposal_id',
        'previous_user_id',
        'previous_user_name',
        'new_user_id',
        'new_user_name',
        'assigned_by',
        'assigned_by_name',
    ];

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function previousUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'previous_user_id');
    }

    public function newUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'new_user_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
