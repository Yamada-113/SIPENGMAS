<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistVerification extends Model
{
    public const STATUS_SESUAI = 'sesuai';
    public const STATUS_TIDAK_SESUAI = 'tidak_sesuai';
    public const STATUS_BELUM_DIPERIKSA = 'belum_diperiksa';

    protected $table = 'checklist_verifications';

    protected $fillable = [
        'proposal_id',
        'checklist_item_id',
        'status',
        'catatan',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(ChecklistItem::class, 'checklist_item_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
