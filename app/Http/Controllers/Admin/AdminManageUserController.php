<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminManageUserController extends Controller
{
    private const ALLOWED_ROLES = [
        'Dosen',
        'Dosen Pengusul',
        'Wakil Dekan 3',
        'Dekan',
        'Kepala Pusat 1',
        'Kepala Pusat 2',
        'Kepala Pusat 3',
        'Kepala Pusat 4',
        'Kepala Pusat 5',
        'Wakil Rektor 3',
        'Admin',
    ];

    /**
     * @return array<int, string>
     */
    private function allowedRoles(): array
    {
        $customRoles = Role::query()
            ->where('is_active', true)
            ->pluck('nama')
            ->filter()
            ->all();

        return array_values(array_unique(array_merge(self::ALLOWED_ROLES, $customRoles)));
    }

    public function index(Request $request)
    {
        $query = User::oldest();
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('nidn', 'like', "%{$search}%");
            });
        }
        $perPage = $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 50, 100])) {
            $perPage = 10;
        }
        $users = $query->paginate($perPage)->appends($request->query());
        return view('admin.admin_manage_user', compact('users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nidn' => 'nullable|numeric|unique:users,nidn',
            'name' => 'required|string|max:255',
            'username' => 'required|string|unique:users,username',
            'password' => 'required|string|min:3',
            'role' => ['required', Rule::in($this->allowedRoles())],
        ]);
        User::create([
            'nidn' => $request->nidn,
            'name' => $request->name,
            'fakultas' => $request->fakultas,
            'prodi' => $request->prodi,
            'username' => $request->username,
            'role' => $request->role,
            'password' => Hash::make($request->password),
        ]);
        return redirect()->back()->with('success', 'Akun berhasil ditambahkan!');
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'nidn' => 'nullable|numeric|unique:users,nidn,' . $user->id,
            'name' => 'required|string|max:255',
            'username' => 'required|string|unique:users,username,' . $user->id,
            'password' => 'nullable|string|min:3',
            'role' => ['required', Rule::in($this->allowedRoles())],
        ]);
        $data = [
            'nidn' => $request->nidn,
            'name' => $request->name,
            'fakultas' => $request->fakultas,
            'prodi' => $request->prodi,
            'username' => $request->username,
            'role' => $request->role,
        ];
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }
        $user->update($data);
        return redirect()->back()->with('success', 'Data akun berhasil diperbarui!');
    }
}