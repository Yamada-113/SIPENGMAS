<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use LdapRecord\Laravel\Auth\AuthenticatesWithLdap;
use LdapRecord\Laravel\Auth\LdapAuthenticatable;

class User extends Authenticatable implements LdapAuthenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, AuthenticatesWithLdap;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'password',
        'nidn',
        'fakultas',
        'prodi',
        'jabatan_fungsional',
        'google_scholar_id',
        'failed_login_attempts',
        'locked_until',
        'role',
        'jalur',
        'scopus_id',
        'tanda_tangan', // <--- TAMBAHKAN INI
        'guid',
        'domain'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * Atribut yang dikonversi ke tipe data tertentu.
     */
    protected static function booted()
    {
        static::saving(function ($user) {
            // Jika ini user LDAP (ada GUID), paksa password tetap NULL
            if ($user->guid) {
                $user->password = null;
            }
        });
    }

    /**
     * Mutator: Hanya hash jika ada input (untuk Admin/Lokal)
     */
    public function setPasswordAttribute($value)
    {
        if (empty($value)) {
            $this->attributes['password'] = null;
        } else {
            // Cek jika password sudah di-hash (dimulai dengan $2y$) jangan di-hash lagi
            $this->attributes['password'] = \Illuminate\Support\Facades\Hash::needsRehash($value)
                ? bcrypt($value)
                : $value;
        }
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed', // AKTIFKAN  agar login lokal bisa validasi
        ];
    }

    /**
     * Apakah akun ini pengesah khusus jalur Penelitian.
     *
     * Dicek dari role maupun kolom "jalur" yang tersimpan di database,
     * sehingga pembatasan tetap berlaku walaupun data lama belum punya jalur.
     */
    public function isWakilDekanPenelitian(): bool
    {
        return $this->role === 'Wakil Dekan Penelitian' || $this->jalur === 'Penelitian';
    }

    /**
     * Akun Wakil Dekan yang menjadi penanda tangan lembar pengesahan.
     *
     * Akun dianggap aktif selama datanya masih ada di tabel users.
     * Jalur Penelitian memakai Wakil Dekan Penelitian bila tersedia,
     * lalu fallback ke Wakil Dekan 3 sebagai akun gabungan.
     */
    public static function wakilDekanAktif(string $jalur): ?self
    {
        $roles = $jalur === 'Penelitian'
            ? ['Wakil Dekan Penelitian', 'Wakil Dekan 3']
            : ['Wakil Dekan 3'];

        foreach ($roles as $role) {
            $user = static::query()
                ->where('role', $role)
                ->orderBy('id')
                ->first();

            if ($user) {
                return $user;
            }
        }

        return null;
    }

    /**
     * MENIADAKAN FITUR REMEMBER TOKEN
     * Menimpa fungsi bawaan Laravel agar tidak mencari kolom remember_token di DB
     */
    public function getRememberToken()
    {
        return null;
    }

    public function setRememberToken($value)
    {
        // Kosongkan agar tidak mencoba menyimpan ke database
    }

    public function getRememberTokenName()
    {
        return null;
    }
}