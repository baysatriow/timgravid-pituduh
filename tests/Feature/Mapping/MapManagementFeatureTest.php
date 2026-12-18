<?php

namespace Tests\Feature\Mapping;

use App\Models\Customer;
use App\Models\GraveBlock;
use App\Models\Location;
use App\Models\LocationLandmark;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MapManagementFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Location::create(['code' => 'KA', 'name' => 'Karang Anyar', 'latitude' => -6.9225937, 'longitude' => 107.6016502]);
        Location::create(['code' => 'DK', 'name' => 'Dayeuhkolot', 'latitude' => -6.99, 'longitude' => 107.62]);
    }

    // ---- Pin blok ----

    public function test_admin_can_move_an_existing_pin(): void
    {
        $block = $this->block('KA-001', ['latitude' => -6.92250, 'longitude' => 107.60160]);

        $this->actingAs($this->user())
            ->patchJson(route('blocks.update_coordinates', $block->id), ['latitude' => -6.92260, 'longitude' => 107.60170])
            ->assertOk();

        $this->assertSame(-6.9226, $block->fresh()->latitude);
        $this->assertSame(107.6017, $block->fresh()->longitude);
    }

    public function test_moving_a_pin_keeps_the_zone_when_not_sent(): void
    {
        $block = $this->block('KA-002', ['zone' => 'Utara']);

        $this->actingAs($this->user())
            ->patchJson(route('blocks.update_coordinates', $block->id), ['latitude' => -6.9226, 'longitude' => 107.6016])
            ->assertOk();

        $this->assertSame('Utara', $block->fresh()->zone);
    }

    public function test_blank_zone_is_stored_as_empty(): void
    {
        $block = $this->block('KA-003', ['zone' => 'Utara']);

        $this->actingAs($this->user())
            ->patchJson(route('blocks.update_coordinates', $block->id), ['latitude' => -6.9226, 'longitude' => 107.6016, 'zone' => '   '])
            ->assertOk();

        $this->assertNull($block->fresh()->zone);
    }

    public static function invalidPins(): array
    {
        return [
            'hanya latitude' => [['latitude' => -6.9226]],
            'hanya longitude' => [['longitude' => 107.6016]],
            'latitude di luar rentang' => [['latitude' => -91, 'longitude' => 107.6016]],
            'longitude di luar rentang' => [['latitude' => -6.9226, 'longitude' => 181]],
            'koordinat bukan angka' => [['latitude' => 'utara', 'longitude' => 'timur']],
            'nama zona terlalu panjang' => [['latitude' => -6.9226, 'longitude' => 107.6016, 'zone' => 'zzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzzz']],
        ];
    }

    #[DataProvider('invalidPins')]
    public function test_invalid_pin_input_is_rejected(array $input): void
    {
        $block = $this->block('KA-004');

        $this->actingAs($this->user())
            ->patchJson(route('blocks.update_coordinates', $block->id), $input)
            ->assertUnprocessable();

        $this->assertNull($block->fresh()->latitude);
        $this->assertNull($block->fresh()->longitude);
    }

    public function test_pinning_is_recorded_in_the_activity_log(): void
    {
        $block = $this->block('KA-005');

        $this->actingAs($this->user())
            ->patchJson(route('blocks.update_coordinates', $block->id), ['latitude' => -6.9226, 'longitude' => 107.6016]);

        $this->assertDatabaseHas('activity_logs', ['activity' => 'BLOCK_PIN_UPDATE']);
    }

    public static function forbiddenRoles(): array
    {
        return ['approver' => ['approver'], 'pengawas' => ['pengawas']];
    }

    #[DataProvider('forbiddenRoles')]
    public function test_other_roles_cannot_change_the_map(string $role): void
    {
        $block = $this->block('KA-006');
        $landmark = $this->landmark();
        $this->actingAs($this->user($role));

        $this->patchJson(route('blocks.update_coordinates', $block->id), ['latitude' => -6.9, 'longitude' => 107.6])->assertForbidden();
        $this->putJson(route('locations.update_map_bounds', 'KA'), $this->bounds())->assertForbidden();
        $this->putJson(route('locations.landmarks.update', $landmark->id), ['name' => 'Diubah'])->assertForbidden();
        $this->deleteJson(route('locations.landmarks.destroy', $landmark->id))->assertForbidden();

        $this->assertNull($block->fresh()->latitude);
        $this->assertSame('Pintu Masuk', $landmark->fresh()->name);
    }

    public function test_guest_cannot_manage_landmarks_or_calibration(): void
    {
        $landmark = $this->landmark();

        $this->postJson(route('locations.landmarks.store', 'KA'), [])->assertUnauthorized();
        $this->deleteJson(route('locations.landmarks.destroy', $landmark->id))->assertUnauthorized();
        $this->putJson(route('locations.update_map_bounds', 'KA'), $this->bounds())->assertUnauthorized();
    }

    // ---- Patokan ----

    public static function landmarkTypes(): array
    {
        return array_combine(array_keys(LocationLandmark::TYPES), array_map(fn ($type) => [$type], array_keys(LocationLandmark::TYPES)));
    }

    #[DataProvider('landmarkTypes')]
    public function test_every_landmark_type_can_be_added(string $type): void
    {
        $this->actingAs($this->user())
            ->postJson(route('locations.landmarks.store', 'KA'), ['name' => 'Titik', 'type' => $type, 'latitude' => -6.9226, 'longitude' => 107.6016])
            ->assertCreated()
            ->assertJsonPath('landmark.type', $type);
    }

    public static function invalidLandmarks(): array
    {
        $valid = ['name' => 'Titik', 'type' => 'entrance', 'latitude' => -6.9226, 'longitude' => 107.6016];

        return [
            'tanpa nama' => [['name' => ''] + $valid],
            'jenis tidak dikenal' => [['type' => 'lain-lain-sekali'] + $valid],
            'tanpa koordinat' => [['latitude' => null] + $valid],
            'koordinat di luar rentang' => [['longitude' => 200] + $valid],
            'keterangan terlalu panjang' => [['description' => str_repeat('a', 501)] + $valid],
        ];
    }

    #[DataProvider('invalidLandmarks')]
    public function test_invalid_landmark_input_is_rejected(array $input): void
    {
        $this->actingAs($this->user())
            ->postJson(route('locations.landmarks.store', 'KA'), $input)
            ->assertUnprocessable();

        $this->assertDatabaseCount('location_landmarks', 0);
    }

    // ---- Kalibrasi foto drone ----

    public function test_calibration_saves_bounds_center_and_opacity(): void
    {
        $this->actingAs($this->user())
            ->putJson(route('locations.update_map_bounds', 'KA'), $this->bounds() + ['opacity' => 0.8])
            ->assertOk();

        $location = Location::find('KA');
        $this->assertSame([[-6.923, 107.601], [-6.922, 107.602]], $location->map_bounds);
        $this->assertSame(-6.9225, $location->latitude);
        $this->assertSame(107.6015, $location->longitude);
        $this->assertSame(0.8, $location->map_default_opacity);
    }

    public static function invalidBounds(): array
    {
        $valid = ['south' => -6.923, 'west' => 107.601, 'north' => -6.922, 'east' => 107.602];

        return [
            'utara di bawah selatan' => [['north' => -6.924] + $valid],
            'timur di kiri barat' => [['east' => 107.600] + $valid],
            'batas tidak lengkap' => [array_diff_key($valid, ['east' => 0])],
            'transparansi di luar rentang' => [$valid + ['opacity' => 2]],
        ];
    }

    #[DataProvider('invalidBounds')]
    public function test_invalid_calibration_is_rejected(array $input): void
    {
        $this->actingAs($this->user())
            ->putJson(route('locations.update_map_bounds', 'KA'), $input)
            ->assertUnprocessable();

        $this->assertNull(Location::find('KA')->map_bounds);
    }

    // ---- Blok makam ----

    public function test_admin_can_add_a_block_with_uppercase_code(): void
    {
        $this->actingAs($this->user())->post(route('blocks.store'), ['id' => 'ka-900', 'location_code' => 'KA'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('grave_blocks', ['id' => 'KA-900', 'status' => 'available']);
    }

    public function test_duplicate_block_code_is_rejected(): void
    {
        $this->block('KA-901');

        $this->actingAs($this->user())->post(route('blocks.store'), ['id' => 'KA-901', 'location_code' => 'KA'])->assertSessionHasErrors('id');

        $this->assertDatabaseCount('grave_blocks', 1);
    }

    public static function blockStatuses(): array
    {
        return array_combine(
            ['tersedia', 'dipesan', 'terisi 1', 'terisi 2', 'penuh'],
            array_map(fn ($status) => [$status], ['available', 'reserved', 'occupied_1', 'occupied_2', 'occupied_3'])
        );
    }

    #[DataProvider('blockStatuses')]
    public function test_status_change_is_reflected_on_the_public_map(string $status): void
    {
        $block = $this->block('KA-902');

        $this->actingAs($this->user())->put(route('blocks.update', $block->id), ['status' => $status])->assertSessionHasNoErrors();

        $this->getJson(route('public.api.map_data', ['location' => 'KA']))->assertJsonPath('blocks.0.status', $status);
    }

    public function test_unknown_block_status_is_rejected(): void
    {
        $block = $this->block('KA-903');

        $this->actingAs($this->user())->put(route('blocks.update', $block->id), ['status' => 'rusak'])->assertSessionHasErrors('status');

        $this->assertSame('available', $block->fresh()->status);
    }

    // ---- Data peta ----

    public function test_map_data_only_returns_the_selected_location(): void
    {
        $this->block('KA-010');
        $this->block('DK-010', ['location_code' => 'DK']);
        $this->landmark();

        $this->getJson(route('public.api.map_data', ['location' => 'DK']))
            ->assertOk()
            ->assertJsonPath('location.code', 'DK')
            ->assertJsonCount(1, 'blocks')
            ->assertJsonPath('blocks.0.id', 'DK-010')
            ->assertJsonCount(0, 'landmarks');
    }

    public function test_block_status_api_returns_pins_of_one_location(): void
    {
        $this->block('KA-011', ['latitude' => -6.9226, 'longitude' => 107.6016]);
        $this->block('DK-011', ['location_code' => 'DK']);

        $this->getJson('/api/block-status?location=KA')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', 'KA-011')
            ->assertJsonPath('0.latitude', -6.9226);
    }

    public function test_order_page_marks_owned_available_and_occupied_blocks(): void
    {
        $admin = $this->user();
        $this->block('KA-020');
        $this->block('KA-021', ['status' => 'occupied_1']);
        $this->block('KA-022', ['status' => 'occupied_1']);
        $customer = Customer::create(['name' => 'Keluarga Uji', 'nik' => '3273010101900001', 'phone_number' => '081234567890', 'address' => 'Bandung']);
        Order::create(['customer_id' => $customer->id, 'block_id' => 'KA-022', 'deceased_name' => 'Almarhum Uji', 'relationship' => 'Orang Tua', 'status' => 'active', 'created_by' => $admin->id]);

        $this->actingAs($admin)
            ->getJson(route('orders.api.blocks', ['location' => 'KA', 'customer_nik' => '3273010101900001']))
            ->assertOk()
            ->assertJsonPath('0.map_status', 'available')
            ->assertJsonPath('0.is_clickable', true)
            ->assertJsonPath('1.map_status', 'occupied')
            ->assertJsonPath('1.is_clickable', false)
            ->assertJsonPath('2.map_status', 'owned')
            ->assertJsonPath('2.is_clickable', true);
    }

    private function user(string $role = 'admin'): User
    {
        return User::create(['name' => 'Uji ' . $role, 'email' => $role . '-' . uniqid() . '@example.test', 'password' => 'password', 'role' => $role]);
    }

    private function block(string $id, array $attributes = []): GraveBlock
    {
        return GraveBlock::create($attributes + ['id' => $id, 'location_code' => 'KA', 'status' => 'available']);
    }

    private function landmark(): LocationLandmark
    {
        return LocationLandmark::create(['location_code' => 'KA', 'name' => 'Pintu Masuk', 'type' => 'entrance', 'latitude' => -6.9228, 'longitude' => 107.6016]);
    }

    private function bounds(): array
    {
        return ['south' => -6.923, 'west' => 107.601, 'north' => -6.922, 'east' => 107.602];
    }
}
