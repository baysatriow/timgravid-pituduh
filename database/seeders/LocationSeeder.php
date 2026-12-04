<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Location;
use App\Models\GraveBlock;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            [
                'code' => 'DK',
                'name' => 'Dayeuh Kolot',
                'latitude' => -6.9870180,
                'longitude' => 107.6283140,
                'map_type' => 'overlay',
                'map_image_path' => 'maps/DK.webp',
                'map_bounds' => [[-6.9871788, 107.6281153], [-6.9868572, 107.6285127]],
                'map_max_zoom' => 22,
                'map_default_opacity' => 0.95,
            ],
            [
                'code' => 'KA',
                'name' => 'Karang Anyar',
                'latitude' => -6.9225937,
                'longitude' => 107.6016502,
                'map_type' => 'overlay',
                'map_image_path' => 'maps/KA.webp',
                'map_bounds' => [[-6.9228968, 107.6013456], [-6.9222907, 107.6019548]],
                'map_max_zoom' => 22,
                'map_default_opacity' => 0.95,
            ],
            [
                'code' => 'KU',
                'name' => 'Dalem Kaum',
                'latitude' => -6.9216410,
                'longitude' => 107.6055150,
                'map_type' => 'overlay',
                'map_image_path' => 'maps/KU.webp',
                'map_bounds' => [[-6.9217625, 107.6053549], [-6.9215195, 107.6056751]],
                'map_max_zoom' => 22,
                'map_default_opacity' => 0.95,
            ],
        ];

        foreach ($locations as $loc) {
            Location::updateOrCreate(
                ['code' => $loc['code']],
                [
                    'name' => $loc['name'],
                    'latitude' => $loc['latitude'],
                    'longitude' => $loc['longitude'],
                    'map_type' => $loc['map_type'],
                    'map_image_path' => $loc['map_image_path'],
                    'map_bounds' => $loc['map_bounds'],
                    'map_max_zoom' => $loc['map_max_zoom'],
                    'map_default_opacity' => $loc['map_default_opacity'],
                ]
            );

            // Generate 30 Blok per lokasi
            for ($i = 1; $i <= 30; $i++) {
                $nomor = str_pad($i, 3, '0', STR_PAD_LEFT);
                $blockId = $loc['code'] . '-' . $nomor;

                GraveBlock::firstOrCreate(
                    ['id' => $blockId],
                    [
                        'location_code' => $loc['code'],
                        'status' => 'available',
                        'last_burial_date' => null,
                    ]
                );
            }
        }
    }
}