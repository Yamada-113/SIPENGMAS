<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deadline extends Model
{
    public const TYPE_PROGRESS_REPORT = 'laporan_kemajuan';

    public const TYPE_FINAL_REPORT = 'laporan_akhir';

    protected $fillable = [
        'type',
        'due_date',
        'set_by',
    ];

    protected $casts = [
        'due_date' => 'date',
    ];

    public function setter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'set_by');
    }
}
