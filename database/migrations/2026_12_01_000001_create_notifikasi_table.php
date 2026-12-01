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
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
<<<<<<< HEAD
            $table->string('tipe', 50);
            $table->string('judul', 255);
            $table->text('pesan');
            $table->string('tautan', 255);
            $table->enum('status', ['Belum Dibaca', 'Sudah Dibaca'])->default('Belum Dibaca');
            $table->timestamps();

            $table->index(['user_id', 'status']);
=======
            $table->foreignId('laporan_id')->constrained('laporan_kerusakan')->cascadeOnDelete();
            $table->string('nomor_tiket', 50);
            $table->string('judul', 150);
            $table->text('pesan');
            $table->string('status_laporan', 50)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at', 'created_at'], 'idx_notifikasi_user_read_created');
>>>>>>> e83402f41354d0187d2690cc94acaaa6b01fc6e3
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
<<<<<<< HEAD
=======

>>>>>>> e83402f41354d0187d2690cc94acaaa6b01fc6e3
