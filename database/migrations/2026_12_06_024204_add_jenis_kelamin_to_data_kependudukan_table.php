<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan jenis kelamin (Laki-laki / Perempuan) pada master data kependudukan.
     */
    public function up(): void
    {
        Schema::table('data_kependudukan', function (Blueprint $table) {
            $table->string('jenis_kelamin', 20)->nullable()->after('nama_lengkap');
        });
    }

    /**
     * Batalkan penambahan kolom jenis kelamin.
     */
    public function down(): void
    {
        Schema::table('data_kependudukan', function (Blueprint $table) {
            $table->dropColumn('jenis_kelamin');
        });
    }
};
