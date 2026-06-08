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
            ['code' => 'DK', 'name' => 'Dayeuh Kolot', 'latitude' => -6.9856, 'longitude' => 107.6186],
            ['code' => 'KA', 'name' => 'Karang Anyar', 'latitude' => -6.9255, 'longitude' => 107.6033],
            ['code' => 'KU', 'name' => 'Dalem Kaum', 'latitude' => -6.9219, 'longitude' => 107.6064], 
        ];

        foreach ($locations as $loc) {
            Location::updateOrCreate(
                ['code' => $loc['code']],
                [
                    'name' => $loc['name'],
                    'latitude' => $loc['latitude'],
                    'longitude' => $loc['longitude'],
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