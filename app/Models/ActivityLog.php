<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ActivityLog extends Model
{
    protected $table = 'activity_logs';

    protected $fillable = [
        'user_id',
        'action',
        'description',
        'subject_type',
        'subject_id',
        'properties',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    public static function record(
        ?User $actor,
        string $action,
        string $description,
        ?Model $subject = null,
        array $properties = []
    ): ?self {
        if (! Schema::hasTable('activity_logs')) {
            return null;
        }

        return static::create([
            'user_id' => $actor?->getKey() ?? auth()->id(),
            'action' => $action,
            'description' => $description,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'properties' => $properties,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
