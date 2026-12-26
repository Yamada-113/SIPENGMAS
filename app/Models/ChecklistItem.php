<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ChecklistItem extends Model
{
    protected $table = 'checklist_items';

    protected $fillable = [
        'nama',
        'label',
        'kode',
        'deskripsi',
        'skema',
        'tahap',
        'urutan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ChecklistItem $item): void {
            if (blank($item->nama) && filled($item->label)) {
                $item->nama = $item->label;
            }

            if (blank($item->label) && filled($item->nama)) {
                $item->label = $item->nama;
            }

            if (blank($item->kode) && filled($item->nama)) {
                $item->kode = str_replace('-', '_', Str::slug($item->nama));
            }
        });
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(ChecklistVerification::class, 'checklist_item_id');
    }
}
