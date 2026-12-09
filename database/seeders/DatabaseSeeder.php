<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * DemoSchoolSeeder adalah satu-satunya sumber kebenaran data demo
     * (akun, pengaturan, master data, absensi). Keduanya idempotent
     * sehingga aman dijalankan berulang / migrate:fresh --seed.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('Seeder demo tidak boleh dijalankan di lingkungan produksi.');
        }

        $this->call([
            RoleSeeder::class,
            DemoSchoolSeeder::class,
        ]);
    }
}
