<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelurahan', function (Blueprint $table) {
            $table->string('kode_kelurahan', 15)->change();
        });
    }

    public function down(): void
    {
        Schema::table('kelurahan', function (Blueprint $table) {
            $table->string('kode_kelurahan', 10)->change();
        });
    }
};
