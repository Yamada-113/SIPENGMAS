<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, Role $role): bool
    {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, Role $role): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(User $user, Role $role): bool
    {
        return $this->isAdmin($user);
    }

    private function isAdmin(User $user): bool
    {
        if ($user->role === 'Admin') {
            return true;
        }

        if (empty($user->role)) {
            return false;
        }

        $role = Role::query()
            ->where('is_active', true)
            ->where(function ($query) use ($user): void {
                $query->where('nama', $user->role)->orWhere('name', $user->role);
            })
            ->first();

        if (! $role) {
            return false;
        }

        $permissions = $role->hak_akses ?? $role->permissions ?? [];

        if (! is_array($permissions)) {
            return false;
        }

        return in_array('Admin', $permissions, true)
            || (array_key_exists('Admin', $permissions) && (bool) $permissions['Admin']);
    }
}
