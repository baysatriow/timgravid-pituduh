<?php

namespace Tests\Feature\Mapping;

use App\Models\Customer;
use App\Models\GraveBlock;
use App\Models\Location;
use App\Models\LocationLandmark;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InteractiveMapFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'admin'): User
    {
        return User::create([
            'name' => 'Test ' . $role,
            'email' => $role . '-' . uniqid() . '@example.test',
            'password' => 'password',
            'role' => $role,
        ]);
    }

    private function makeLocation(): Location
    {
        return Location::create([
            'code' => 'KA',
            'name' => 'Karang Anyar',
            'latitude' => -6.9225937,
            'longitude' => 107.6016502,
            'map_type' => 'overlay',
            'map_image_path' => 'maps/KA.webp',
            'map_bounds' => [[-6.9228968, 107.6013456], [-6.9222907, 107.6019548]],
            'map_max_zoom' => 22,
            'map_default_opacity' => 0.95,
        ]);
    }

    public function test_admin_can_pin_update_and_clear_block_coordinates(): void
    {
        $admin = $this->makeUser('admin');
        $location = $this->makeLocation();
        $block = GraveBlock::create([
            'id' => 'KA-001',
            'location_code' => $location->code,
            'status' => 'available',
        ]);

        $response = $this->actingAs($admin)
            ->patchJson(route('blocks.update_coordinates', $block->id), [
                'latitude' => -6.9226101,
                'longitude' => 107.6016402,
                'zone' => 'Utara',
            ]);

        $response->assertOk()
            ->assertJsonPath('block.id', 'KA-001')
            ->assertJsonPath('block.zone', 'Utara');

        $this->assertDatabaseHas('grave_blocks', [
            'id' => 'KA-001',
            'zone' => 'Utara',
        ]);

        // Clear pin
        $clear = $this->actingAs($admin)
            ->patchJson(route('blocks.update_coordinates', $block->id), [
                'latitude' => null,
                'longitude' => null,
            ]);

        $clear->assertOk()
            ->assertJsonPath('block.latitude', null)
            ->assertJsonPath('block.longitude', null);
    }

    public function test_admin_can_manage_landmarks_and_calibrate_map_bounds(): void
    {
        $admin = $this->makeUser('super_admin');
        $location = $this->makeLocation();

        $create = $this->actingAs($admin)
            ->postJson(route('locations.landmarks.store', $location->code), [
                'name' => 'Pintu Masuk Utama',
                'type' => 'entrance',
                'description' => 'Akses dari Jl. Karang Anyar',
                'latitude' => -6.922845,
                'longitude' => 107.60163,
            ]);

        $create->assertCreated()
            ->assertJsonPath('landmark.name', 'Pintu Masuk Utama')
            ->assertJsonPath('landmark.type', 'entrance');

        $landmarkId = $create->json('landmark.id');

        $update = $this->actingAs($admin)
            ->putJson(route('locations.landmarks.update', $landmarkId), [
                'name' => 'Gerbang Utama Selatan',
                'latitude' => -6.92284,
                'longitude' => 107.60164,
            ]);

        $update->assertOk()
            ->assertJsonPath('landmark.name', 'Gerbang Utama Selatan');

        $calibrate = $this->actingAs($admin)
            ->putJson(route('locations.update_map_bounds', $location->code), [
                'south' => -6.9229,
                'west' => 107.6013,
                'north' => -6.9222,
                'east' => 107.6020,
                'opacity' => 0.9,
            ]);

        $calibrate->assertOk()
            ->assertJsonPath('location.code', 'KA');

        $delete = $this->actingAs($admin)
            ->deleteJson(route('locations.landmarks.destroy', $landmarkId));

        $delete->assertOk()->assertJsonPath('deleted', true);
        $this->assertDatabaseMissing('location_landmarks', ['id' => $landmarkId]);
    }

    public function test_non_admin_cannot_mutate_map_pins_or_landmarks(): void
    {
        $pengawas = $this->makeUser('pengawas');
        $location = $this->makeLocation();
        $block = GraveBlock::create([
            'id' => 'KA-002',
            'location_code' => $location->code,
            'status' => 'available',
        ]);

        $this->actingAs($pengawas)
            ->patchJson(route('blocks.update_coordinates', $block->id), [
                'latitude' => -6.9226,
                'longitude' => 107.6016,
            ])
            ->assertForbidden();

        $this->actingAs($pengawas)
            ->postJson(route('locations.landmarks.store', $location->code), [
                'name' => 'Unauthorized Gate',
                'type' => 'entrance',
                'latitude' => -6.9228,
                'longitude' => 107.6016,
            ])
            ->assertForbidden();
    }

    public function test_public_map_data_endpoint_returns_overlay_blocks_and_landmarks(): void
    {
        $location = $this->makeLocation();
        GraveBlock::create([
            'id' => 'KA-010',
            'location_code' => $location->code,
            'status' => 'available',
            'latitude' => -6.92255,
            'longitude' => 107.60162,
            'zone' => 'Tengah',
        ]);
        LocationLandmark::create([
            'location_code' => $location->code,
            'name' => 'Pintu Masuk Utama',
            'type' => 'entrance',
            'description' => 'Gerbang selatan',
            'latitude' => -6.92284,
            'longitude' => 107.60163,
        ]);

        $response = $this->getJson(route('public.api.map_data', ['location' => 'KA']));

        $response->assertOk()
            ->assertJsonPath('location.code', 'KA')
            ->assertJsonPath('location.map_type', 'overlay')
            ->assertJsonPath('blocks.0.id', 'KA-010')
            ->assertJsonPath('blocks.0.zone', 'Tengah')
            ->assertJsonPath('landmarks.0.name', 'Pintu Masuk Utama')
            ->assertJsonPath('landmarks.0.type', 'entrance');
    }

    public function test_all_map_enabled_pages_render_without_blade_or_server_errors(): void
    {
        $admin = $this->makeUser('admin');
        $location = $this->makeLocation();
        $block = GraveBlock::create([
            'id' => 'KA-020',
            'location_code' => $location->code,
            'status' => 'occupied_1',
            'latitude' => -6.92255,
            'longitude' => 107.60162,
            'zone' => 'Utara',
        ]);
        $customer = Customer::create([
            'name' => 'Penanggung Jawab Uji',
            'nik' => '3273010101900001',
            'phone_number' => '081234567890',
            'address' => 'Bandung',
        ]);
        $order = Order::create([
            'customer_id' => $customer->id,
            'block_id' => $block->id,
            'deceased_name' => 'Almarhum Uji',
            'relationship' => 'Orang Tua',
            'burial_date' => now()->subYear(),
            'status' => 'active',
            'created_by' => $admin->id,
        ]);

        $this->get(route('landing'))->assertOk();
        $this->actingAs($admin)->get(route('blocks.index', ['location' => 'KA']))->assertOk();
        $this->actingAs($admin)->get(route('orders.create'))->assertOk();
        $this->actingAs($admin)->get(route('orders.show', $order->id))->assertOk();
    }
}
