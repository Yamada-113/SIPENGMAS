<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Panduan extends Model
{
    use HasFactory;

    /**
     * fillable
     *
     * @var array
     */
    protected $fillable = [
        'title',
        'file',
        'is_published',
        'is_active',
    ];

    protected $table = 'panduan';

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopePublished($query)
    {
        return $query
            ->where('is_published', true)
            ->where('is_active', true);
    }
}
