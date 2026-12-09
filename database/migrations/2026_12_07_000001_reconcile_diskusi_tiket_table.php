<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReconcileDiskusiTiketTable extends Migration
{
    /**
     * PBI-17 (SPK-17): Rekonsiliasi skema Commit 1 (diskusi_pengajuan / isi_pesan)
     * menjadi tabel standar operasional Sprint 2 (diskusi_tiket / pesan) secara aman
     * tanpa menghapus atau merusak data yang sudah ada.
     */
    public function up()
    {
        if (Schema::hasTable('diskusi_pengajuan') && !Schema::hasTable('diskusi_tiket')) {
            Schema::rename('diskusi_pengajuan', 'diskusi_tiket');
        }

        if (Schema::hasTable('diskusi_tiket') && Schema::hasColumn('diskusi_tiket', 'isi_pesan') && !Schema::hasColumn('diskusi_tiket', 'pesan')) {
            $driver = DB::getDriverName();

            if ($driver === 'mysql') {
                DB::statement('ALTER TABLE diskusi_tiket CHANGE isi_pesan pesan TEXT NOT NULL');
                if (Schema::hasColumn('diskusi_tiket', 'waktu_kirim')) {
                    DB::statement('ALTER TABLE diskusi_tiket MODIFY waktu_kirim TIMESTAMP NULL DEFAULT NULL');
                }
            } else {
                DB::statement('ALTER TABLE diskusi_tiket RENAME COLUMN isi_pesan TO pesan');
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        if (Schema::hasTable('diskusi_tiket') && Schema::hasColumn('diskusi_tiket', 'pesan') && !Schema::hasColumn('diskusi_tiket', 'isi_pesan')) {
            $driver = DB::getDriverName();

            if ($driver === 'mysql') {
                DB::statement('ALTER TABLE diskusi_tiket CHANGE pesan isi_pesan TEXT NOT NULL');
            } else {
                DB::statement('ALTER TABLE diskusi_tiket RENAME COLUMN pesan TO isi_pesan');
            }
        }

        if (Schema::hasTable('diskusi_tiket') && !Schema::hasTable('diskusi_pengajuan')) {
            Schema::rename('diskusi_tiket', 'diskusi_pengajuan');
        }
    }
}
