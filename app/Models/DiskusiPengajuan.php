<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiskusiPengajuan extends Model
{
    use HasFactory;

    protected $table = 'diskusi_pengajuan';

    protected $fillable = [
        'tiket_pengujian_id',
        'user_id',
        'isi_pesan',
        'waktu_kirim',
    ];

    protected $casts = [
        'waktu_kirim' => 'datetime',
    ];

    /**
     * Relasi ke tiket pengujian yang terkait.
     */
    public function tiketPengujian()
    {
        return $this->belongsTo(TiketPengujian::class, 'tiket_pengujian_id');
    }

    /**
     * Relasi ke pengguna pengirim pesan.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
