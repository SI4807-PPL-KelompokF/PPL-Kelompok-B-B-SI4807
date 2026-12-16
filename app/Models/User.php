<?php

namespace App\Models;

use App\Notifications\TelyujiResetPasswordNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_LABORAN = 'laboran';
    public const ROLE_PEMOHON = 'pemohon';

    public const ALLOWED_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_LABORAN,
        self::ROLE_PEMOHON,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'nama_lengkap',
        'email',
        'password',
        'role',
        'nomor_induk',
        'no_telepon',
        'avatar',
        'fakultas_id',
        'prodi_id',
        'foto_identitas',
        'status_validasi_ktm',
        'is_suspended',
        'alasan_suspend',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_suspended' => 'boolean',
    ];

    public function isAdmin(): bool
    {
        return ($this->role ?? self::ROLE_PEMOHON) === self::ROLE_ADMIN;
    }

    public function isLaboran(): bool
    {
        return ($this->role ?? self::ROLE_PEMOHON) === self::ROLE_LABORAN;
    }

    public function isPemohon(): bool
    {
        return ($this->role ?? self::ROLE_PEMOHON) === self::ROLE_PEMOHON;
    }

    public function displayName(): string
    {
        $display = trim((string) ($this->nama_lengkap ?: $this->name));

        return $display !== '' ? $display : (string) $this->email;
    }

    public function roleLabel(): string
    {
        if ($this->isAdmin()) {
            return 'Admin';
        }

        if ($this->isLaboran()) {
            return 'Laboran';
        }

        return 'Pemohon';
    }

    public function roleChipClass(): string
    {
        if ($this->isAdmin()) {
            return 'tu-chip--jasmine';
        }

        if ($this->isLaboran()) {
            return 'lu-chip--flame';
        }

        return 'tu-chip--cream';
    }

    /**
     * Rute beranda utama sesuai peran pengguna.
     */
    public function homeRoute(): string
    {
        if ($this->isAdmin() && Route::has('admin.dashboard')) {
            return route('admin.dashboard');
        }

        if ($this->isAdmin() && Route::has('admin.users.index')) {
            return route('admin.users.index');
        }

        if ($this->isLaboran() && Route::has('laboran.pengujian.index')) {
            return route('laboran.pengujian.index');
        }

        return route('home');
    }

    /**
     * Kirim notifikasi atur ulang kata sandi berbahasa Indonesia bermerek Telyuji.
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new TelyujiResetPasswordNotification($token));
    }

    public function tiketPengujian()
    {
        return $this->hasMany(TiketPengujian::class, 'user_id');
    }

    /**
     * Pesan diskusi yang dikirim oleh pengguna (PBI-17).
     */
    public function diskusiTiket()
    {
        return $this->hasMany(DiskusiTiket::class, 'user_id');
    }

    /**
     * Alias kompatibilitas relasi diskusiPengajuan -> diskusiTiket.
     */
    public function diskusiPengajuan()
    {
        return $this->diskusiTiket();
    }

    /**
     * Cek apakah profil akademik pemohon sudah tervalidasi.
     */
    public function isValidasiKtm(): bool
    {
        return ($this->status_validasi_ktm ?? 'Belum Tervalidasi') === 'Tervalidasi';
    }

    /**
     * Cek apakah validasi KTM pemohon ditolak oleh Laboran.
     */
    public function isKtmDitolak(): bool
    {
        return ($this->status_validasi_ktm ?? '') === 'Ditolak';
    }

    /**
     * Cek apakah data profil wajib PBI-01 sudah dilengkapi.
     */
    public function isProfilLengkap(): bool
    {
        return !empty($this->nama_lengkap)
            && !empty($this->nomor_induk)
            && !empty($this->fakultas_id)
            && !empty($this->prodi_id);
    }

    /**
     * URL publik foto profil jika tersedia di disk public.
     */
    public function avatarUrl(): ?string
    {
        if (empty($this->avatar) || !Storage::disk('public')->exists($this->avatar)) {
            return null;
        }

        if (Route::has('profil.avatar')) {
            return route('profil.avatar', ['v' => md5($this->avatar)]);
        }

        return Storage::disk('public')->url($this->avatar);
    }

    /**
     * Maksimal 2 huruf inisial nama pengguna untuk fallback avatar.
     */
    public function initials(): string
    {
        $source = trim((string) ($this->name ?: $this->nama_lengkap));
        if ($source === '') {
            return 'U';
        }

        $parts = preg_split('/\s+/', $source, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2));
        }

        return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
    }

    /**
     * Relasi Eloquent ke Fakultas (PBI-03).
     */
    public function fakultas()
    {
        return $this->belongsTo(Fakultas::class, 'fakultas_id');
    }

    /**
     * Relasi Eloquent ke Program Studi (PBI-03).
     */
    public function prodi()
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    /**
     * Tangguhkan (suspend) akun pemohon dengan alasan tertentu (PBI-02 / SPK-2).
     */
    public function suspendAkun(string $alasan): bool
    {
        return $this->update([
            'is_suspended' => true,
            'alasan_suspend' => $alasan,
        ]);
    }

    /**
     * Cabut status suspend pemohon (PBI-02 / SPK-2).
     */
    public function cabutSuspend(): bool
    {
        return $this->update([
            'is_suspended' => false,
            'alasan_suspend' => null,
        ]);
    }
}
