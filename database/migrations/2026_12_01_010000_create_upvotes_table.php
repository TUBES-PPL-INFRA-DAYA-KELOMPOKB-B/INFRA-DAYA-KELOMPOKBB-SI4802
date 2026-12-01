<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Sesuai PRD Bagian 3.1.8: Tabel relasi upvote warga terhadap laporan kerusakan.
     */
    public function up(): void
    {
        Schema::create('upvotes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_id')->constrained('laporan_kerusakan')->cascadeOnDelete();
            $table->foreignId('warga_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            // Kombinasi laporan_id dan warga_id unik untuk mencegah upvote ganda per akun (FR-40-03 / AC-40-03)
            $table->unique(['laporan_id', 'warga_id'], 'upvotes_laporan_warga_unique');
            $table->index('laporan_id');
            $table->index('warga_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('upvotes');
    }
};
