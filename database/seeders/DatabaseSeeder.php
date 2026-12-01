<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Jalankan seeder database aplikasi.
     */
    public function run(): void
    {
        $this->call([
            KategoriSeeder::class,
            DataKependudukanSeeder::class,
            UserSeeder::class,
            PengaduanSeeder::class,
            AspirasiSeeder::class,
            ModerasiSeeder::class,
            KomentarSeeder::class,
            PengaduanTertundaSeeder::class,
        ]);
    }
}
