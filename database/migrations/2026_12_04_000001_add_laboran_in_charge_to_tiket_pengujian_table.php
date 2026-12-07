<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddLaboranInChargeToTiketPengujianTable extends Migration
{
    /**
     * Run the migrations.
     * SPK-11: Menambahkan kolom laboran_in_charge sebagai penanggung jawab (PIC) pengujian.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('tiket_pengujian') && !Schema::hasColumn('tiket_pengujian', 'laboran_in_charge')) {
            if (DB::getDriverName() === 'sqlite') {
                // Laravel 8 SQLiteGrammar mengabaikan foreign key pada ALTER TABLE; pakai definisi kolom inline agar ON DELETE SET NULL aktif.
                DB::statement('ALTER TABLE tiket_pengujian ADD COLUMN laboran_in_charge INTEGER NULL REFERENCES users(id) ON DELETE SET NULL');
                return;
            }

            Schema::table('tiket_pengujian', function (Blueprint $table) {
                $table->foreignId('laboran_in_charge')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('tiket_pengujian') && Schema::hasColumn('tiket_pengujian', 'laboran_in_charge')) {
            Schema::table('tiket_pengujian', function (Blueprint $table) {
                try {
                    $table->dropForeign(['laboran_in_charge']);
                } catch (\Throwable $e) {
                    // SQLite tidak mendukung dropForeign secara terpisah pada tabel yang sudah ada.
                }

                $table->dropColumn('laboran_in_charge');
            });
        }
    }
}
