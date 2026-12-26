<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $table = 'roles';

    protected $fillable = [
        'nama',
        'name',
        'hak_akses',
        'permissions',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'hak_akses' => 'array',
            'permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Role $role): void {
            if (blank($role->nama) && filled($role->name)) {
                $role->nama = $role->name;
            }

            if (blank($role->name) && filled($role->nama)) {
                $role->name = $role->nama;
            }

            if ($role->isDirty('nama') && ! $role->isDirty('name')) {
                $role->name = $role->nama;
            }

            if ($role->isDirty('name') && ! $role->isDirty('nama')) {
                $role->nama = $role->name;
            }

            if ($role->hak_akses === null && $role->permissions === null) {
                $role->hak_akses = [];
                $role->permissions = [];
            } elseif ($role->isDirty('hak_akses') && ! $role->isDirty('permissions')) {
                $role->permissions = $role->hak_akses;
            } elseif ($role->isDirty('permissions') && ! $role->isDirty('hak_akses')) {
                $role->hak_akses = $role->permissions;
            }
        });
    }
}
