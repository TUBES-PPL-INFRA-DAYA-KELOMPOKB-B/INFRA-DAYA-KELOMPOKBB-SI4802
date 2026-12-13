<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('umpan_balik', function (Blueprint $table) {
            if (! Schema::hasColumn('umpan_balik', 'skor_rating')) {
                $table->unsignedTinyInteger('skor_rating')->nullable()->after('warga_id');
            }
            if (! Schema::hasColumn('umpan_balik', 'ulasan')) {
                $table->text('ulasan')->nullable()->after('skor_rating');
            }
        });
    }

    public function down(): void
    {
        Schema::table('umpan_balik', function (Blueprint $table) {
            $cols = array_filter(['skor_rating', 'ulasan'], fn ($c) => Schema::hasColumn('umpan_balik', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
