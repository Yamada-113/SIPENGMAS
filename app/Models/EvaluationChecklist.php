<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationChecklist extends Model
{
    protected $fillable = [
        'proposal_id',
        'evaluator_id',
        'checklist_items',
        'catatan',
    ];

    protected $casts = [
        'checklist_items' => 'array',
    ];

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class, 'proposal_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }
}
