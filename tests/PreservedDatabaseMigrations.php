<?php

namespace Tests;

use App\Models\Kecamatan;
use Database\Seeders\DatabaseSeeder;

trait PreservedDatabaseMigrations
{
    /**
     * Memastikan database memiliki skema dan data seeder lengkap sebelum test dimulai.
     * Jika database belum memiliki 30 kecamatan, seeder DatabaseSeeder otomatis dijalankan.
     * Trait ini TIDAK PERNAH menjalankan migrate:rollback di akhir test, sehingga database
     * tetap utuh dan selalu siap untuk diuji coba secara manual oleh pengguna di browser.
     */
    public function setUpPreservedDatabaseMigrations(): void
    {
        try {
            if (Kecamatan::count() < 30) {
                $this->artisan('migrate');
                $this->seed(DatabaseSeeder::class);
            }
        } catch (\Throwable $e) {
            $this->artisan('migrate');
            $this->seed(DatabaseSeeder::class);
        }
    }
}
