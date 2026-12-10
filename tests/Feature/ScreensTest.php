<?php

namespace Tests\Feature;

use App\Models\NetworkLink;
use App\Models\Office;
use App\Models\User;
use App\Services\ShipmentService;
use App\Support\Barcode;
use App\Support\NetworkMap;
use Tests\TestCase;

class ScreensTest extends TestCase
{
    public function test_barcode_encodes_code128_with_checksum(): void
    {
        $svg = Barcode::svg('PH26121012345');

        // Mỗi ký tự 3 vạch, cộng ký tự bắt đầu, checksum (3 vạch mỗi cái) và ký tự dừng (4 vạch).
        $this->assertSame(13 * 3 + 3 + 3 + 4, substr_count($svg, '<rect'));
        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringContainsString('aria-label="PH26121012345"', $svg);
    }

    public function test_label_is_printable_only_by_owner(): void
    {
        $shipment = app(ShipmentService::class)->create($this->shipmentInput(), $this->user('khachhang'));

        $this->actingAs($this->user('khachhang'))->get("/shipments/{$shipment->code}/label")
            ->assertOk()->assertSee($shipment->code)->assertSee('<svg', false);
        $this->actingAs(User::factory()->create())->get("/shipments/{$shipment->code}/label")->assertNotFound();
    }

    public function test_shipment_list_filters_by_group(): void
    {
        $service = app(ShipmentService::class);
        $customer = $this->user('khachhang');
        $kept = $service->create($this->shipmentInput(), $customer);
        $cancelled = $service->cancel($service->create($this->shipmentInput(), $customer), $customer);

        $this->actingAs($customer)->get('/shipments?group=closed')
            ->assertOk()->assertSee($cancelled->code)->assertDontSee($kept->code);
    }

    public function test_network_map_places_every_office_inside_the_canvas(): void
    {
        $map = NetworkMap::build(Office::all(), NetworkLink::all());

        $this->assertCount(Office::count(), $map['nodes']);
        $this->assertCount(NetworkLink::count() / 2, $map['edges']);
        foreach ($map['nodes'] as $node) {
            $this->assertGreaterThanOrEqual(0, $node['x']);
            $this->assertLessThanOrEqual(NetworkMap::WIDTH, $node['x']);
            $this->assertGreaterThanOrEqual(0, $node['y']);
            $this->assertLessThanOrEqual(NetworkMap::HEIGHT, $node['y']);
        }
    }

    public function test_staff_screens_render(): void
    {
        $this->actingAs($this->user('admin'))->get('/admin/network')->assertOk()->assertSee('Sơ đồ tuyến');
        $this->actingAs($this->user('admin'))->get('/admin?days=30')->assertOk()->assertSee('Đang diễn ra');
        $this->actingAs($this->user('tiepnhan'))->get('/shipments/create')->assertOk()->assertSee('Tạm tính');
    }
}
