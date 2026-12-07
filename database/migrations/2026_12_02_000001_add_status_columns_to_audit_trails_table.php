<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddStatusColumnsToAuditTrailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('audit_trails', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_trails', 'status_lama')) {
                $table->string('status_lama', 50)->nullable()->after('aksi');
            }

            if (!Schema::hasColumn('audit_trails', 'status_baru')) {
                $table->string('status_baru', 50)->nullable()->after('status_lama');
            }

            $table->index('status_baru', 'audit_trails_status_baru_index');
            $table->index(['tiket_pengujian_id', 'created_at'], 'audit_trails_tiket_created_index');
        });

        // Backfill catatan audit lama agar seluruh log menampilkan Status Lama & Status Baru secara konsisten.
        DB::table('audit_trails')
            ->whereNull('status_baru')
            ->where('aksi', 'PENGAJUAN_SAMPEL_BARU')
            ->update([
                'status_lama' => null,
                'status_baru' => 'Menunggu Verifikasi',
            ]);

        DB::table('audit_trails')
            ->whereNull('status_baru')
            ->whereIn('aksi', ['TERIMA_FISIK', 'VERIFIKASI_DIGITAL'])
            ->update([
                'status_lama' => 'Menunggu Verifikasi',
                'status_baru' => 'Dalam Antrean',
            ]);

        DB::table('audit_trails')
            ->whereNull('status_baru')
            ->where('aksi', 'PROSES_MESIN')
            ->update([
                'status_lama' => 'Dalam Antrean',
                'status_baru' => 'Sedang Diuji',
            ]);

        DB::table('audit_trails')
            ->whereNull('status_baru')
            ->where('aksi', 'UNGGAH_HASIL_UJI')
            ->update([
                'status_lama' => 'Sedang Diuji',
                'status_baru' => 'Selesai',
            ]);

        DB::table('audit_trails')
            ->whereNull('status_baru')
            ->where('aksi', 'REVISI_HASIL_UJI')
            ->update([
                'status_lama' => 'Selesai',
                'status_baru' => 'Selesai',
            ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('audit_trails', function (Blueprint $table) {
            $table->dropIndex('audit_trails_tiket_created_index');
            $table->dropIndex('audit_trails_status_baru_index');

            if (Schema::hasColumn('audit_trails', 'status_baru')) {
                $table->dropColumn('status_baru');
            }

            if (Schema::hasColumn('audit_trails', 'status_lama')) {
                $table->dropColumn('status_lama');
            }
        });
    }
}
