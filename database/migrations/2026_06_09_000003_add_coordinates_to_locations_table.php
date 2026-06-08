<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
        });

        // Seed default coordinates for existing TPU/Locations
        DB::table('locations')->where('code', 'KA')->update([
            'latitude' => -6.9255,
            'longitude' => 107.6033
        ]);
        DB::table('locations')->where('code', 'KU')->update([
            'latitude' => -6.9219,
            'longitude' => 107.6064
        ]);
        DB::table('locations')->where('code', 'DK')->update([
            'latitude' => -6.9856,
            'longitude' => 107.6186
        ]);
    }

    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};
