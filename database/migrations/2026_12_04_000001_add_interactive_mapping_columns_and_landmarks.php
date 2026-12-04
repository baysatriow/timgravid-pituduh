<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->string('map_type', 20)->default('none')->after('longitude');
            $table->string('map_image_path')->nullable()->after('map_type');
            $table->json('map_bounds')->nullable()->after('map_image_path');
            $table->unsignedTinyInteger('map_max_zoom')->default(22)->after('map_bounds');
            $table->decimal('map_default_opacity', 3, 2)->default(0.95)->after('map_max_zoom');
        });

        Schema::table('grave_blocks', function (Blueprint $table) {
            $table->decimal('latitude', 10, 8)->nullable()->after('last_burial_date');
            $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            $table->string('zone', 50)->nullable()->after('longitude');
        });

        Schema::create('location_landmarks', function (Blueprint $table) {
            $table->id();
            $table->string('location_code', 10);
            $table->string('name', 120);
            $table->string('type', 30)->default('landmark'); // entrance, parking, mosque, office, landmark, pathway
            $table->text('description')->nullable();
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->timestamps();

            $table->foreign('location_code')
                ->references('code')
                ->on('locations')
                ->onDelete('cascade');
            $table->index('location_code');
        });

        // Update koordinat & overlay drone akurat untuk 3 lokasi TPU
        $mapDefaults = [
            'KA' => [
                'latitude' => -6.9225937,
                'longitude' => 107.6016502,
                'map_type' => 'overlay',
                'map_image_path' => 'maps/KA.webp',
                'map_bounds' => json_encode([[-6.9228968, 107.6013456], [-6.9222907, 107.6019548]]),
                'map_max_zoom' => 22,
                'map_default_opacity' => 0.95,
            ],
            'DK' => [
                'latitude' => -6.9870180,
                'longitude' => 107.6283140,
                'map_type' => 'overlay',
                'map_image_path' => 'maps/DK.webp',
                'map_bounds' => json_encode([[-6.9871788, 107.6281153], [-6.9868572, 107.6285127]]),
                'map_max_zoom' => 22,
                'map_default_opacity' => 0.95,
            ],
            'KU' => [
                'latitude' => -6.9216410,
                'longitude' => 107.6055150,
                'map_type' => 'overlay',
                'map_image_path' => 'maps/KU.webp',
                'map_bounds' => json_encode([[-6.9217625, 107.6053549], [-6.9215195, 107.6056751]]),
                'map_max_zoom' => 22,
                'map_default_opacity' => 0.95,
            ],
        ];

        foreach ($mapDefaults as $code => $values) {
            if (DB::table('locations')->where('code', $code)->exists()) {
                DB::table('locations')->where('code', $code)->update($values);
            }
        }

        // Seed landmark pintu masuk awal untuk Karang Anyar jika lokasi ada
        if (DB::table('locations')->where('code', 'KA')->exists()
            && ! DB::table('location_landmarks')->where('location_code', 'KA')->exists()) {
            DB::table('location_landmarks')->insert([
                [
                    'location_code' => 'KA',
                    'name' => 'Pintu Masuk Utama Jl. Karang Anyar',
                    'type' => 'entrance',
                    'description' => 'Akses utama masuk area pemakaman dari Jalan Karang Anyar.',
                    'latitude' => -6.9228450,
                    'longitude' => 107.6016300,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('location_landmarks');

        Schema::table('grave_blocks', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'zone']);
        });

        Schema::table('locations', function (Blueprint $table) {
            $table->dropColumn([
                'map_type',
                'map_image_path',
                'map_bounds',
                'map_max_zoom',
                'map_default_opacity',
            ]);
        });
    }
};
