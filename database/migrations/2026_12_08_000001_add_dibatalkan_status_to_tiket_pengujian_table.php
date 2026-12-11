<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddDibatalkanStatusToTiketPengujianTable extends Migration
{
    /**
     * Nonaktifkan transaksi migrasi otomatis agar PRAGMA foreign_keys pada SQLite dapat dieksekusi.
     *
     * @var bool
     */
    public $withinTransaction = false;

    /**
     * Tambahkan status 'Dibatalkan' pada kolom status tiket_pengujian (SPK-25).
     * Kompatibel untuk MySQL (JawsDB) dan SQLite (Testing/CI).
     */
    public function up(): void
    {
        if (!Schema::hasTable('tiket_pengujian')) {
            return;
        }

        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            $tableSql = DB::table('sqlite_master')
                ->where('type', 'table')
                ->where('name', 'tiket_pengujian')
                ->value('sql');

            if (!$tableSql || strpos($tableSql, "'Dibatalkan'") !== false) {
                return;
            }

            $newTableSql = str_replace(
                "'Ditolak'",
                "'Ditolak', 'Dibatalkan'",
                $tableSql
            );

            // Ganti nama tabel target menjadi tabel sementara
            $tempTableSql = preg_replace(
                '/CREATE\s+TABLE\s+("?tiket_pengujian"?)/i',
                'CREATE TABLE "tiket_pengujian_spk25_tmp"',
                $newTableSql,
                1
            );

            $indexes = DB::table('sqlite_master')
                ->where('type', 'index')
                ->where('tbl_name', 'tiket_pengujian')
                ->whereNotNull('sql')
                ->pluck('sql')
                ->all();

            DB::statement('PRAGMA foreign_keys = OFF');
            try {
                DB::statement($tempTableSql);
                DB::statement('INSERT INTO "tiket_pengujian_spk25_tmp" SELECT * FROM "tiket_pengujian"');
                DB::statement('DROP TABLE "tiket_pengujian"');
                DB::statement('ALTER TABLE "tiket_pengujian_spk25_tmp" RENAME TO "tiket_pengujian"');

                foreach ($indexes as $indexSql) {
                    DB::statement($indexSql);
                }
            } finally {
                DB::statement('PRAGMA foreign_keys = ON');
            }

            return;
        }

        if ($driver === 'mysql') {
            DB::statement(
                "ALTER TABLE tiket_pengujian MODIFY COLUMN status ENUM('Menunggu Verifikasi','Dalam Antrean','Sedang Diuji','Selesai','Ditolak','Dibatalkan') NOT NULL DEFAULT 'Menunggu Verifikasi'"
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('tiket_pengujian')) {
            return;
        }

        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement(
                "ALTER TABLE tiket_pengujian MODIFY COLUMN status ENUM('Menunggu Verifikasi','Dalam Antrean','Sedang Diuji','Selesai','Ditolak') NOT NULL DEFAULT 'Menunggu Verifikasi'"
            );
        }
    }
}
