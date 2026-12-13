<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('hasil_perbaikan')) {
            Schema::create('hasil_perbaikan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('disposisi_id')->unique()->constrained('disposisi_penugasan')->cascadeOnDelete();
                $table->foreignId('petugas_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('foto_bukti_sesudah')->nullable();
                $table->text('catatan_perbaikan')->nullable();
                $table->timestamp('tanggal_selesai')->nullable();
                $table->timestamps();

                $table->index('tanggal_selesai', 'hasil_perbaikan_tanggal_selesai_idx');
            });
        }

        // Optimasi index untuk performa query Dashboard SLA (NFR-01 <= 3 detik)
        Schema::table('disposisi_penugasan', function (Blueprint $table) {
            $table->index(['tanggal_disposisi', 'tenggat_waktu'], 'disposisi_tanggal_tenggat_idx');
        });

        Schema::table('riwayat_status', function (Blueprint $table) {
            $table->index(['laporan_id', 'status', 'created_at'], 'riwayat_laporan_status_created_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        try {
            Schema::table('riwayat_status', function (Blueprint $table) {
                $table->dropIndex('riwayat_laporan_status_created_idx');
            });
        } catch (Throwable $e) {
        }

        try {
            Schema::table('disposisi_penugasan', function (Blueprint $table) {
                $table->dropIndex('disposisi_tanggal_tenggat_idx');
            });
        } catch (Throwable $e) {
        }

        Schema::dropIfExists('hasil_perbaikan');
    }
};
