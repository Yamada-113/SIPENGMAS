<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deadline extends Model
{
    public const TYPE_PROGRESS_REPORT = 'laporan_kemajuan';

    public const TYPE_FINAL_REPORT = 'laporan_akhir';

    public const TYPE_PROPOSAL = 'proposal';

    protected $fillable = [
        'type',
        'announcement_id',
        'deadline_date',
        'set_by',
    ];

    protected $casts = [
        'deadline_date' => 'date',
    ];

    public function setter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'set_by');
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class, 'announcement_id');
    }

    public static function labelFor(string $type): string
    {
        return match ($type) {
            self::TYPE_PROPOSAL => 'Pengajuan Proposal',
            self::TYPE_PROGRESS_REPORT => 'Laporan Kemajuan',
            self::TYPE_FINAL_REPORT => 'Laporan Akhir',
            default => $type,
        };
    }

    /**
     * Tenggat global laporan kemajuan yang ditetapkan Admin.
     */
    public static function progressReport(): ?self
    {
        return static::query()
            ->where('type', self::TYPE_PROGRESS_REPORT)
            ->first();
    }

    /**
     * Tenggat global laporan akhir yang ditetapkan Admin.
     */
    public static function finalReport(): ?self
    {
        return static::query()
            ->where('type', self::TYPE_FINAL_REPORT)
            ->first();
    }
}
