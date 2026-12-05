<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom kode verifikasi email untuk pendaftar warga baru.
     * Kode disimpan dalam bentuk hash, berlaku terbatas, dan dibatasi jumlah percobaan salahnya.
     *
     * Akun yang sudah ada sebelum fitur ini dianggap sudah terverifikasi agar tidak terkunci.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('kode_verifikasi_email')->nullable()->after('email_verified_at');
            $table->timestamp('kode_verifikasi_kedaluwarsa_pada')->nullable()->after('kode_verifikasi_email');
            $table->unsignedTinyInteger('kode_verifikasi_gagal')->default(0)->after('kode_verifikasi_kedaluwarsa_pada');
            $table->timestamp('kode_verifikasi_dikirim_pada')->nullable()->after('kode_verifikasi_gagal');
        });

        DB::table('users')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
    }

    /**
     * Rollback migrasi.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'kode_verifikasi_email',
                'kode_verifikasi_kedaluwarsa_pada',
                'kode_verifikasi_gagal',
                'kode_verifikasi_dikirim_pada',
            ]);
        });
    }
};
