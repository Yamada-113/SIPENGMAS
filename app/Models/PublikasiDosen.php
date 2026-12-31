<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublikasiDosen extends Model
{
    protected $table = 'publikasi_dosen';

    protected $fillable = [
        'user_id',
        'external_id',
        'hash',
        'title',
        'authors',
        'venue',
        'year',
        'doi',
        'url',
        'is_verified',
        'verified_at',
        'source',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'year' => 'integer',
            'verified_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
