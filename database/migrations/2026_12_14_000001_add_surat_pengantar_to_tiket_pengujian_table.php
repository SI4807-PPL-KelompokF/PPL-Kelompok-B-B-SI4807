<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddSuratPengantarToTiketPengujianTable extends Migration
{
    /**
     * Run the migrations.
     * SPK-29: Menambahkan kolom opsional lampiran surat pengantar riset (path privat & nama berkas).
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('tiket_pengujian')) {
            Schema::table('tiket_pengujian', function (Blueprint $table) {
                if (!Schema::hasColumn('tiket_pengujian', 'surat_pengantar_path')) {
                    $table->string('surat_pengantar_path', 500)->nullable()->after('tautan_file_cloud');
                }
                if (!Schema::hasColumn('tiket_pengujian', 'surat_pengantar_nama')) {
                    $table->string('surat_pengantar_nama', 255)->nullable()->after('surat_pengantar_path');
                }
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
        if (Schema::hasTable('tiket_pengujian')) {
            $columns = array_values(array_filter([
                Schema::hasColumn('tiket_pengujian', 'surat_pengantar_path') ? 'surat_pengantar_path' : null,
                Schema::hasColumn('tiket_pengujian', 'surat_pengantar_nama') ? 'surat_pengantar_nama' : null,
            ]));

            if (empty($columns)) {
                return;
            }

            if (DB::getDriverName() === 'sqlite') {
                foreach ($columns as $column) {
                    DB::statement("ALTER TABLE tiket_pengujian DROP COLUMN {$column}");
                }

                return;
            }

            Schema::table('tiket_pengujian', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
}
