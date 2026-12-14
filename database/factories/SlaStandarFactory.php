<?php

namespace Database\Factories;

use App\Models\KategoriInfrastruktur;
use App\Models\SlaStandar;
use Illuminate\Database\Eloquent\Factories\Factory;

class SlaStandarFactory extends Factory
{
    protected $model = SlaStandar::class;

    public function definition(): array
    {
        return [
            'kategori_id' => KategoriInfrastruktur::factory(),
            'target_respon_jam' => SlaStandar::DEFAULT_TARGET_RESPON_JAM,
            'target_selesai_jam' => SlaStandar::DEFAULT_TARGET_SELESAI_JAM,
            'updated_by' => null,
        ];
    }
}
