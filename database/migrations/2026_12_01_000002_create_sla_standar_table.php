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
        if (! Schema::hasTable('sla_standar')) {
            Schema::create('sla_standar', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kategori_id')
                    ->unique()
                    ->constrained('kategori_infrastruktur')
                    ->cascadeOnDelete();
                $table->unsignedInteger('target_respon_jam')->default(24);
                $table->unsignedInteger('target_selesai_jam')->default(168);
                $table->foreignId('updated_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sla_standar');
    }
};
