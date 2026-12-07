<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationChecklist extends Model
{
    protected $fillable = [
        'proposal_id',
        'checklist_items',
        'hasil',
        'catatan_revisi',
        'verified_by',
    ];

    protected $casts = [
        'checklist_items' => 'array',
    ];

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
