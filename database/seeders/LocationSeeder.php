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
            ['code' => 'DK', 'name' => 'Dayeuh Kolot'],
            ['code' => 'KA', 'name' => 'Karang Anyar'],
            ['code' => 'KU', 'name' => 'Dalem Kaum'], 
        ];

        foreach ($locations as $loc) {
            Location::updateOrCreate(
                ['code' => $loc['code']],
                ['name' => $loc['name']]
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