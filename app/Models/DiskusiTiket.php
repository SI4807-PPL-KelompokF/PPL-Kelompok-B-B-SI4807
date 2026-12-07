<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiskusiTiket extends Model
{
    use HasFactory;

    protected $table = 'diskusi_tiket';

    protected $fillable = [
        'tiket_pengujian_id',
        'user_id',
        'pesan',
        'waktu_kirim',
    ];

    protected $casts = [
        'waktu_kirim' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function (DiskusiTiket $diskusi) {
            if (!$diskusi->waktu_kirim) {
                $diskusi->waktu_kirim = now();
            }
        });
    }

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
