<?php

namespace Database\Factories;

use App\Models\Kecamatan;
use Illuminate\Database\Eloquent\Factories\Factory;

class KecamatanFactory extends Factory
{
    protected $model = Kecamatan::class;

    public function definition(): array
    {
        return [
            'kode_kecamatan' => strtoupper(fake()->unique()->bothify('KC-####??')),
            'nama_kecamatan' => 'Kecamatan '.fake()->city(),
        ];
    }
}
