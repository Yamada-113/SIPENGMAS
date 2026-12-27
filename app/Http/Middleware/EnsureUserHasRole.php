<?php

namespace App\Http\Middleware;

use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403);
        }

        // Ambil role terbaru dari basis data agar perubahan role langsung
        // berlaku pada sesi aktif tanpa menunggu pengguna login ulang.
        $currentRole = $user->exists
            ? User::query()->whereKey($user->getKey())->value('role')
            : $user->role;

        if ($currentRole === null || ! $this->hasAccess($currentRole, $roles)) {
            abort(403);
        }

        $user->setAttribute('role', $currentRole);
        $user->syncOriginalAttribute('role');

        return $next($request);
    }

    /**
     * @param  array<int, string>  $roles
     */
    private function hasAccess(string $currentRole, array $roles): bool
    {
        if (in_array($currentRole, $roles, true)) {
            return true;
        }

        $role = Role::query()
            ->where('is_active', true)
            ->where(function ($query) use ($currentRole): void {
                $query->where('nama', $currentRole)->orWhere('name', $currentRole);
            })
            ->first();

        if (! $role) {
            return false;
        }

        $permissions = $role->hak_akses ?? $role->permissions ?? [];

        foreach ($roles as $required) {
            if (in_array($required, $permissions, true)) {
                return true;
            }

            if (is_array($permissions) && array_key_exists($required, $permissions) && $permissions[$required]) {
                return true;
            }
        }

        return false;
    }
}
