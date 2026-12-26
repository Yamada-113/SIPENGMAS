<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KriteriaPenilaian extends Model
{
    protected $table = 'kriteria_penilaians';

    protected $fillable = [
        'nama',
        'deskripsi',
        'bobot',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'bobot' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function penilaians(): HasMany
    {
        return $this->hasMany(ProposalPenilaian::class, 'kriteria_penilaian_id');
    }
}
