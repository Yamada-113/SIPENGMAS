<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Services\MahasiswaDirectoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use LdapRecord\Container;

class DosenCekAnggotaProposal extends Controller
{
    public function checkMahasiswa(Request $request, MahasiswaDirectoryService $directory)
    {
        $npm = trim((string) $request->query('id', ''));

        if (! preg_match('/^\d{10}$/', $npm)) {
            return response()->json([
                'success' => false,
                'message' => 'NPM harus terdiri dari tepat 10 digit angka.',
            ], 422);
        }

        try {
            $student = $directory->findByNpm([$npm]);

            if (isset($student[$npm])) {
                return response()->json([
                    'success' => true,
                    'nama' => $student[$npm],
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'NPM tidak ditemukan pada data direktori mahasiswa.',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Gagal mencari mahasiswa melalui LDAP: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Server direktori LDAP sedang tidak dapat dihubungi. Coba kembali beberapa saat lagi.',
            ], 503);
        }
    }

    public function checkId(Request $request)
    {
        $id = trim((string) $request->query('id', ''));

        if ($id === '') {
            return response()->json([
                'success' => false,
                'message' => 'ID/NPM/NIP wajib diisi.',
            ], 422);
        }

        try {
            $connection = Container::getConnection('default');
            $user = $connection->query()
                ->where('description', '=', $id)
                ->first();

            if ($user) {
                $nama = $user['displayname'][0] ?? $user['cn'][0] ?? 'Nama Tidak Ditemukan';

                return response()->json([
                    'success' => true,
                    'nama' => $nama,
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Data tidak ditemukan',
            ]);
        } catch (\Exception $e) {
            Log::error('Detail Error LDAP: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Server direktori LDAP sedang tidak dapat dihubungi. Coba kembali beberapa saat lagi.',
            ], 503);
        }
    }
}
