<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan waktu warga menyetujui kebijakan privasi dan ketentuan saat registrasi.
     * Berbeda dengan persetujuan_pada yang mencatat waktu akun disetujui.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('kebijakan_disetujui_pada')->nullable()->after('persetujuan_pada');
        });
    }

    /**
     * Rollback migrasi.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('kebijakan_disetujui_pada');
        });
    }
};
