<?php

namespace Database\Seeders;

use App\Models\KategoriInfrastruktur;
use App\Models\SlaStandar;
use App\Models\User;
use Illuminate\Database\Seeder;

class SlaStandarSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::where('role', 'admin')->value('id');
        $kategoris = KategoriInfrastruktur::all();

        foreach ($kategoris as $kategori) {
            SlaStandar::firstOrCreate(
                ['kategori_id' => $kategori->id],
                [
                    'target_respon_jam' => SlaStandar::DEFAULT_TARGET_RESPON_JAM,
                    'target_selesai_jam' => SlaStandar::DEFAULT_TARGET_SELESAI_JAM,
                    'updated_by' => $adminId,
                ]
            );
        }
    }
}
