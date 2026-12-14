<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * PBI-42: Menambahkan kolom penyimpanan hasil perhitungan skor prioritas pendukung pada laporan_kerusakan.
     */
    public function up(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->decimal('skor_prioritas', 6, 2)->nullable()->after('prioritas');
            $table->string('skor_prioritas_status', 40)->default('belum_dihitung')->after('skor_prioritas');
            $table->json('skor_prioritas_rincian')->nullable()->after('skor_prioritas_status');
            $table->timestamp('skor_prioritas_updated_at')->nullable()->after('skor_prioritas_rincian');

            $table->index('skor_prioritas', 'laporan_skor_prioritas_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->dropIndex('laporan_skor_prioritas_idx');
            $table->dropColumn([
                'skor_prioritas',
                'skor_prioritas_status',
                'skor_prioritas_rincian',
                'skor_prioritas_updated_at',
            ]);
        });
    }
};
