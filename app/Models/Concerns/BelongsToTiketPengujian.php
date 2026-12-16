<?php

namespace App\Models\Concerns;

use App\Models\TiketPengujian;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTiketPengujian
{
    public function initializeBelongsToTiketPengujian(): void
    {
        $this->casts = array_merge($this->casts, [
            'ukuran_bytes' => 'integer',
            'versi' => 'integer',
        ]);
    }

    public function tiketPengujian(): BelongsTo
    {
        return $this->belongsTo(TiketPengujian::class, 'tiket_pengujian_id');
    }
}
