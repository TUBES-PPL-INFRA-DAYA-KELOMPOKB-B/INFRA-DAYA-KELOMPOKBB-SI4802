<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Sesuai PRD Bagian 3.2.9: Penyimpanan indikasi kandidat laporan duplikat untuk ditinjau Admin DSDABM.
     */
    public function up(): void
    {
        Schema::create('duplikat_laporan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_id')->constrained('laporan_kerusakan')->cascadeOnDelete();
            $table->foreignId('kandidat_laporan_id')->constrained('laporan_kerusakan')->cascadeOnDelete();
            $table->decimal('nilai_kemiripan', 5, 2)->default(0);
            $table->decimal('jarak_meter', 10, 2)->nullable();
            $table->string('alasan_indikasi', 500);
            $table->enum('status_peninjauan', ['belum_ditinjau', 'bukan_duplikat', 'terindikasi_duplikat'])->default('belum_ditinjau');
            $table->foreignId('ditinjau_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditinjau_at')->nullable();
            $table->text('catatan_peninjauan')->nullable();
            $table->timestamps();

            // Hindari penyimpanan kandidat yang sama secara berulang untuk pasangan laporan yang sama
            $table->unique(['laporan_id', 'kandidat_laporan_id'], 'duplikat_laporan_unique');
            $table->index('laporan_id');
            $table->index('kandidat_laporan_id');
            $table->index('status_peninjauan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('duplikat_laporan');
    }
};
