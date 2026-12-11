<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePbi17DiskusiPengajuanTable extends Migration
{
    /**
     * PBI-17 (SPK-17): Tabel diskusi_pengajuan untuk ruang diskusi & catatan tiket pengajuan.
     * Menyimpan pesan komunikasi antara Pemohon dan Laboran terkait tiket pengujian.
     */
    public function up()
    {
        Schema::create('diskusi_pengajuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tiket_pengujian_id')->constrained('tiket_pengujian')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('isi_pesan');
            $table->timestamp('waktu_kirim');
            $table->timestamps();

            $table->index('tiket_pengujian_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::dropIfExists('diskusi_pengajuan');
    }
}
