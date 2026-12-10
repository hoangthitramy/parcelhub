<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use Tests\TestCase;

class HttpAccessTest extends TestCase
{
    public function test_public_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('Tra cứu hành trình');
        $this->get('/tra-cuu?code=KHONGCO')->assertOk()->assertSee('Không tìm thấy');
    }

    public function test_quote_form_shows_fee_and_route(): void
    {
        $this->post('/tinh-cuoc', [
            'origin_office_id' => $this->office('HN-CG')->id,
            'destination_office_id' => $this->office('HCM-Q1')->id,
            'weight_grams' => 1200,
            'service' => 'standard',
        ])->assertOk()->assertSee('40.000 đ')->assertSee('Trung tâm khai thác Đà Nẵng');
    }

    public function test_every_role_lands_on_its_own_workspace(): void
    {
        $expected = [
            'khachhang' => '/shipments', 'tiepnhan' => '/shipments', 'buuta' => '/postman',
            'buucuc' => '/hub', 'taixe' => '/driver', 'admin' => '/admin',
        ];

        foreach ($expected as $email => $path) {
            $this->actingAs($this->user($email))->get('/dashboard')->assertRedirect($path);
            $this->get($path)->assertOk();
        }
    }

    public function test_roles_are_isolated(): void
    {
        $this->actingAs($this->user('buuta'))->get('/admin')->assertForbidden();
        $this->actingAs($this->user('khachhang'))->get('/hub')->assertForbidden();
        $this->actingAs($this->user('taixe'))->post('/shipments', $this->shipmentInput())->assertForbidden();
    }

    public function test_customer_cannot_see_another_customers_shipment(): void
    {
        $shipment = app(ShipmentService::class)->create($this->shipmentInput(), $this->user('khachhang'));
        $other = User::factory()->create();

        $this->actingAs($other)->get('/shipments/'.$shipment->code)->assertNotFound();
        $this->actingAs($this->user('khachhang'))->get('/shipments/'.$shipment->code)->assertOk();
    }

    public function test_customer_creates_and_cancels_through_the_web(): void
    {
        $this->actingAs($this->user('khachhang'))
            ->post('/shipments', $this->shipmentInput())
            ->assertRedirect()
            ->assertSessionHas('success');

        $shipment = Shipment::latest('id')->first();
        $this->post('/shipments/'.$shipment->code.'/cancel')->assertRedirect();
        $this->assertSame(ShipmentStatus::Cancelled, $shipment->fresh()->status);

        $this->post('/shipments/'.$shipment->code.'/cancel')->assertSessionHas('error');
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->actingAs($this->user('khachhang'))
            ->post('/shipments', $this->shipmentInput(overrides: ['receiver_phone' => '123', 'weight_grams' => 0]))
            ->assertSessionHasErrors(['receiver_phone', 'weight_grams']);
    }
}
