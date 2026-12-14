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
        if (! Schema::hasColumn('umpan_balik', 'ulasan')) {
            Schema::table('umpan_balik', function (Blueprint $table) {
                $table->text('ulasan')->nullable()->after('rating')->comment('Ulasan tertulis warga terkait hasil perbaikan');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('umpan_balik', 'ulasan')) {
            Schema::table('umpan_balik', function (Blueprint $table) {
                $table->dropColumn('ulasan');
            });
        }
    }
};

