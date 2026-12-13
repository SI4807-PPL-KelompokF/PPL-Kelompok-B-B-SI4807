<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddSpecimenReturnedAtToTiketPengujianTable extends Migration
{
    /**
     * Run the migrations.
     * SPK-28: Menambahkan kolom nullable timestamp specimen_returned_at untuk konfirmasi pengambilan sisa spesimen.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('tiket_pengujian') && !Schema::hasColumn('tiket_pengujian', 'specimen_returned_at')) {
            Schema::table('tiket_pengujian', function (Blueprint $table) {
                $table->timestamp('specimen_returned_at')->nullable()->after('completed_at');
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
        if (Schema::hasTable('tiket_pengujian') && Schema::hasColumn('tiket_pengujian', 'specimen_returned_at')) {
            if (DB::getDriverName() === 'sqlite') {
                DB::statement('ALTER TABLE tiket_pengujian DROP COLUMN specimen_returned_at');
                return;
            }

            Schema::table('tiket_pengujian', function (Blueprint $table) {
                $table->dropColumn('specimen_returned_at');
            });
        }
    }
}
