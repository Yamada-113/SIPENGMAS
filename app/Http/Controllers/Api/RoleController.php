<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoleController extends Controller
{
    private const BUILT_IN_ROLES = [
        'Admin',
        'Dosen',
        'Dosen Pengusul',
        'Wakil Dekan',
        'Wakil Dekan 3',
        'Wakil Dekan Penelitian',
        'Wakil Rektor 3',
        'Dekan',
        'Kepala Pusat 1',
        'Kepala Pusat 2',
        'Kepala Pusat 3',
        'Kepala Pusat 4',
        'Kepala Pusat 5',
        'Reviewer',
    ];

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('viewAny', Role::class), 403);

        $roles = Role::query()->orderBy('id')->get();
        $data = $roles->map(fn (Role $role): array => $this->present($role))->values();

        return response()->json([
            'data' => $data,
            'roles' => $data,
            'total' => $roles->count(),
        ]);
    }

    public function show(Request $request, Role $role): JsonResponse
    {
        abort_unless($request->user()?->can('view', $role), 403);

        return response()->json(['data' => $this->present($role)]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('create', Role::class), 403);

        $this->normalizeInput($request);
        $nama = $this->validatedNama($request);
        $hakAkses = $this->normalizeHakAkses($request);
        $this->ensureUniqueNama($nama);

        $role = DB::transaction(function () use ($request, $nama, $hakAkses): Role {
            $role = Role::create([
                'nama' => $nama,
                'name' => $nama,
                'hak_akses' => $hakAkses,
                'permissions' => $hakAkses,
                'deskripsi' => $request->input('deskripsi', $request->input('description')),
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            ]);

            ActivityLog::record(
                $request->user(),
                'role.created',
                'Role baru "' . $role->nama . '" ditambahkan.',
                $role,
                ['nama' => $role->nama, 'hak_akses' => $hakAkses]
            );

            return $role;
        });

        $presented = $this->present($role->refresh());

        return response()->json([
            'message' => 'Role berhasil ditambahkan.',
            'data' => $presented,
            'role' => $presented,
        ], 201);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        abort_unless($request->user()?->can('update', $role), 403);

        $this->normalizeInput($request);
        $nama = $request->exists('nama') || $request->exists('name')
            ? $this->validatedNama($request)
            : $role->nama;
        $this->ensureUniqueNama($nama, $role->id);

        $updates = [
            'nama' => $nama,
            'name' => $nama,
        ];

        if ($request->exists('hak_akses') || $request->exists('permissions') || $request->exists('akses')) {
            $hakAkses = $this->normalizeHakAkses($request);
            $updates['hak_akses'] = $hakAkses;
            $updates['permissions'] = $hakAkses;
        }

        if ($request->exists('deskripsi') || $request->exists('description')) {
            $updates['deskripsi'] = $request->input('deskripsi', $request->input('description'));
        }

        if ($request->has('is_active')) {
            $updates['is_active'] = $request->boolean('is_active');
        }

        $oldNama = $role->nama;
        $oldHakAkses = $role->hak_akses ?? $role->permissions ?? [];

        DB::transaction(function () use ($request, $role, $updates, $oldNama, $oldHakAkses): void {
            $role->update($updates);
            $newHakAkses = $role->hak_akses ?? $role->permissions ?? [];

            ActivityLog::record(
                $request->user(),
                'role.updated',
                'Role "' . $oldNama . '" diperbarui.',
                $role,
                [
                    'nama_lama' => $oldNama,
                    'nama' => $role->nama,
                    'hak_akses_lama' => $oldHakAkses,
                    'hak_akses_baru' => $newHakAkses,
                    'permissions_lama' => $oldHakAkses,
                    'permissions_baru' => $newHakAkses,
                ]
            );
        });

        $presented = $this->present($role->refresh());

        return response()->json([
            'message' => 'Role berhasil diperbarui.',
            'data' => $presented,
            'role' => $presented,
        ]);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        abort_unless($request->user()?->can('delete', $role), 403);

        $nama = $role->nama;

        DB::transaction(function () use ($request, $role, $nama): void {
            $role->delete();

            ActivityLog::record(
                $request->user(),
                'role.deleted',
                'Role "' . $nama . '" dihapus.',
                $role,
                ['nama' => $nama]
            );
        });

        return response()->json([
            'message' => 'Role berhasil dihapus.',
            'success' => true,
        ]);
    }

    private function normalizeInput(Request $request): void
    {
        if (! $request->exists('nama')) {
            foreach (['name', 'nama_role', 'role', 'title'] as $alias) {
                if ($request->exists($alias)) {
                    $request->merge(['nama' => $request->input($alias)]);
                    break;
                }
            }
        }

        if (is_string($request->input('nama'))) {
            $request->merge(['nama' => trim($request->input('nama'))]);
        }

        if (! $request->exists('hak_akses')) {
            foreach (['permissions', 'akses', 'permission', 'izin', 'hak'] as $alias) {
                if ($request->exists($alias)) {
                    $request->merge(['hak_akses' => $request->input($alias)]);
                    break;
                }
            }
        }
    }

    private function validatedNama(Request $request): string
    {
        $nama = $request->input('nama');

        if (! is_string($nama) || trim($nama) === '') {
            throw ValidationException::withMessages([
                'nama' => 'Nama role wajib diisi.',
                'name' => 'Nama role wajib diisi.',
                'nama_role' => 'Nama role wajib diisi.',
            ]);
        }

        $nama = trim($nama);

        if (mb_strlen($nama) > 255) {
            throw ValidationException::withMessages([
                'nama' => 'Nama role maksimal 255 karakter.',
                'name' => 'Nama role maksimal 255 karakter.',
            ]);
        }

        return $nama;
    }

    private function ensureUniqueNama(string $nama, ?int $ignoreId = null): void
    {
        $normalizedNama = mb_strtolower($nama);
        $builtInRoles = array_map('mb_strtolower', self::BUILT_IN_ROLES);

        if (in_array($normalizedNama, $builtInRoles, true)) {
            throw ValidationException::withMessages([
                'nama' => 'Nama role sudah digunakan oleh role sistem.',
                'name' => 'Nama role sudah digunakan oleh role sistem.',
                'nama_role' => 'Nama role sudah digunakan oleh role sistem.',
            ]);
        }

        $duplicate = Role::query()
            ->where(function ($query) use ($nama): void {
                $query->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
                    ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($nama)]);
            })
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'nama' => 'Nama role sudah ada.',
                'name' => 'Nama role sudah ada.',
                'nama_role' => 'Nama role sudah ada.',
            ]);
        }
    }

    /**
     * @return array<int|string, mixed>
     */
    private function normalizeHakAkses(Request $request): array
    {
        $value = $request->input('hak_akses', $request->input('permissions', $request->input('akses')));

        if ($value === null || $value === '') {
            return [];
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }

            return array_values(array_filter(
                array_map('trim', explode(',', $value)),
                fn (string $item): bool => $item !== ''
            ));
        }

        if (is_array($value)) {
            return $value;
        }

        return [$value];
    }

    private function present(Role $role): array
    {
        $hakAkses = $role->hak_akses ?? $role->permissions ?? [];

        return [
            'id' => $role->id,
            'nama' => $role->nama ?? $role->name,
            'name' => $role->name ?? $role->nama,
            'hak_akses' => $hakAkses,
            'permissions' => $role->permissions ?? $hakAkses,
            'akses' => $hakAkses,
            'deskripsi' => $role->deskripsi,
            'is_active' => (bool) $role->is_active,
            'aktif' => (bool) $role->is_active,
            'created_at' => $role->created_at,
            'updated_at' => $role->updated_at,
        ];
    }
}
