<?php

namespace Database\Factories;

use App\Models\DisposisiPenugasan;
use App\Models\HasilPerbaikan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class HasilPerbaikanFactory extends Factory
{
    protected $model = HasilPerbaikan::class;

    public function definition(): array
    {
        return [
            'disposisi_id' => DisposisiPenugasan::factory(),
            'petugas_id' => User::factory()->state(['role' => 'petugas']),
            'foto_bukti_sesudah' => 'laporan/sesudah/sample.jpg',
            'catatan_perbaikan' => fake()->sentence(8),
            'tanggal_selesai' => now(),
        ];
    }
}
