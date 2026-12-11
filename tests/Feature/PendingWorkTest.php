<?php

namespace Tests\Feature;

use App\Models\Office;
use App\Services\AssignmentService;
use App\Services\ShipmentService;
use Tests\TestCase;

/** Quy tắc bàn giao: không khóa người / ngưng bưu cục khi việc còn dở. */
class PendingWorkTest extends TestCase
{
    public function test_postman_with_open_tasks_cannot_be_locked(): void
    {
        $shipment = app(ShipmentService::class)->create($this->shipmentInput(), $this->user('khachhang'));
        app(AssignmentService::class)->assignPickup($shipment, $this->user('buuta'), $this->user('admin'));
        $postman = $this->user('buuta');

        $this->actingAs($this->user('admin'))
            ->from('/admin/users')
            ->post("/admin/users/{$postman->id}/toggle")
            ->assertRedirect('/admin/users')
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'việc thu gom / phát chưa xong'));

        $this->assertTrue($postman->fresh()->is_active);
    }

    public function test_idle_staff_can_be_locked(): void
    {
        $receptionist = $this->user('tiepnhan');

        $this->actingAs($this->user('admin'))->post("/admin/users/{$receptionist->id}/toggle")->assertSessionHas('success');
        $this->assertFalse($receptionist->fresh()->is_active);
    }

    public function test_office_holding_parcels_cannot_be_paused(): void
    {
        app(ShipmentService::class)->create($this->shipmentInput(), $this->user('tiepnhan')); // nhận tại quầy Cầu Giấy
        $office = $this->office('HN-CG');

        $this->actingAs($this->user('admin'))
            ->post("/admin/offices/{$office->id}/toggle")
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'đang nằm tại bưu cục'));

        $this->assertTrue($office->fresh()->is_active);
    }

    public function test_empty_office_can_be_paused(): void
    {
        $office = Office::create(['code' => 'HN-TEST', 'name' => 'Bưu cục thử', 'type' => 'post_office', 'province' => 'Hà Nội', 'region' => 'north']);

        $this->actingAs($this->user('admin'))->post("/admin/offices/{$office->id}/toggle")->assertSessionHas('success');
        $this->assertFalse($office->fresh()->is_active);
    }
}
