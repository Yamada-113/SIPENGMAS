<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Announcement extends Model
{
    protected $fillable = [
        'title',
        'content',
        'kategori',
        'tanggal_buka',
        'tanggal_tutup',
        'attachment_path',
        'is_published',
    ];

    protected $hidden = [
        'attachment_path',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'tanggal_buka' => 'date:Y-m-d',
            'tanggal_tutup' => 'date:Y-m-d',
        ];
    }

    public function proposalDeadline(): HasOne
    {
        return $this->hasOne(Deadline::class)->where('type', Deadline::TYPE_PROPOSAL);
    }
}
