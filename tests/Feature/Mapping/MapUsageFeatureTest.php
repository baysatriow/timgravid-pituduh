<?php

namespace Tests\Feature\Mapping;

use App\Models\Customer;
use App\Models\GraveBlock;
use App\Models\Location;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapUsageFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create(['name' => 'Admin Uji', 'email' => 'map-usage@example.test', 'password' => 'password', 'role' => 'admin']);
        Location::create(['code' => 'KA', 'name' => 'Karang Anyar', 'latitude' => -6.9225937, 'longitude' => 107.6016502]);
    }

    public function test_order_detail_shows_google_maps_route_when_block_is_pinned(): void
    {
        $order = $this->order($this->block('KA-001', -6.92255, 107.60162));

        $this->actingAs($this->admin)->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('google.com/maps/dir/?api=1&amp;destination=-6.92255', false);
    }

    public function test_order_detail_has_no_route_when_block_is_not_pinned(): void
    {
        $order = $this->order($this->block('KA-002'));

        $this->actingAs($this->admin)->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee('google.com/maps/dir', false);
    }

    public function test_order_page_block_search_returns_coordinates_for_fly_to(): void
    {
        $this->block('KA-003', -6.92255, 107.60162);

        $this->actingAs($this->admin)->getJson(route('orders.api.blocks', ['location' => 'KA']))
            ->assertOk()
            ->assertSee('KA-003')
            ->assertSee('-6.92255')
            ->assertSee('107.60162');
    }

    public function test_public_map_data_contains_no_personal_data(): void
    {
        $this->order($this->block('KA-004', -6.92255, 107.60162));

        $body = $this->getJson(route('public.api.map_data', ['location' => 'KA']))->assertOk()->getContent();

        foreach (['Almarhum Uji', 'Keluarga Uji', '3273010101900001', '081234567890'] as $private) {
            $this->assertStringNotContainsString($private, $body);
        }
    }

    public function test_out_of_range_coordinates_are_rejected(): void
    {
        $block = $this->block('KA-005');

        $this->actingAs($this->admin)
            ->patchJson(route('blocks.update_coordinates', $block->id), ['latitude' => 200, 'longitude' => 400])
            ->assertUnprocessable();

        $this->assertNull($block->fresh()->latitude);
    }

    public function test_guest_cannot_change_a_pin(): void
    {
        $block = $this->block('KA-006');

        $this->patchJson(route('blocks.update_coordinates', $block->id), ['latitude' => -6.9, 'longitude' => 107.6])
            ->assertUnauthorized();
    }

    public function test_unknown_location_returns_an_empty_map(): void
    {
        $this->getJson(route('public.api.map_data', ['location' => 'ZZ']))
            ->assertOk()
            ->assertJsonPath('location', null)
            ->assertJsonPath('blocks', []);
    }

    private function block(string $id, ?float $latitude = null, ?float $longitude = null): GraveBlock
    {
        return GraveBlock::create(['id' => $id, 'location_code' => 'KA', 'status' => 'available', 'latitude' => $latitude, 'longitude' => $longitude]);
    }

    private function order(GraveBlock $block): Order
    {
        $customer = Customer::create(['name' => 'Keluarga Uji', 'nik' => '3273010101900001', 'phone_number' => '081234567890', 'address' => 'Bandung']);

        return Order::create([
            'customer_id' => $customer->id,
            'block_id' => $block->id,
            'deceased_name' => 'Almarhum Uji',
            'relationship' => 'Orang Tua',
            'burial_date' => now()->subYear(),
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);
    }
}
