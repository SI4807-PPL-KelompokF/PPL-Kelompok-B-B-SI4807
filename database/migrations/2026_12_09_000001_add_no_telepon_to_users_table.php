<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddNoTeleponToUsersTable extends Migration
{
    /**
     * Run the migrations.
     * SPK-33: Menambahkan kolom no_telepon untuk Menu Profil Multi-Peran.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'no_telepon')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('no_telepon', 25)->nullable()->after('nomor_induk');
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
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'no_telepon')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('no_telepon');
            });
        }
    }
}
