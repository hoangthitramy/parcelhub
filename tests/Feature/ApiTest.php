<?php

namespace Tests\Feature;

use App\Services\ShipmentService;
use Tests\TestCase;

class ApiTest extends TestCase
{
    private function token(string $email = 'khachhang'): string
    {
        return $this->postJson('/api/tokens', ['email' => $email.'@parcelhub.test', 'password' => 'password'])
            ->assertCreated()->json('token');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->postJson('/api/tokens', ['email' => 'khachhang@parcelhub.test', 'password' => 'sai'])
            ->assertUnprocessable();
    }

    public function test_quote_returns_fee_route_and_eta(): void
    {
        $this->postJson('/api/quote', [
            'origin_office_id' => $this->office('HN-CG')->id,
            'destination_office_id' => $this->office('HCM-Q1')->id,
            'weight_grams' => 1200,
            'service' => 'standard',
        ])
            ->assertOk()
            ->assertJsonPath('data.zone', 'inter_region')
            ->assertJsonPath('data.fee.total', 40000)
            ->assertJsonCount(5, 'data.route')
            ->assertJsonPath('data.route.2.code', 'HUB-DN');
    }

    public function test_customer_creates_lists_and_cancels_via_api(): void
    {
        $headers = ['Authorization' => 'Bearer '.$this->token()];

        $code = $this->postJson('/api/shipments', $this->shipmentInput(), $headers)
            ->assertCreated()
            ->assertJsonPath('data.status', 'created')
            ->assertJsonPath('data.fee.total', 40000)
            ->json('data.code');

        $this->getJson('/api/shipments', $headers)->assertOk()->assertJsonPath('data.0.code', $code);

        $this->postJson("/api/shipments/{$code}/cancel", ['reason' => 'Đặt nhầm'], $headers)
            ->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->postJson("/api/shipments/{$code}/cancel", [], $headers)
            ->assertUnprocessable()->assertJsonStructure(['message']);
    }

    public function test_public_tracking_hides_personal_data(): void
    {
        $shipment = app(ShipmentService::class)->create($this->shipmentInput(), $this->user('khachhang'));

        $this->getJson('/api/tracking/'.$shipment->code)
            ->assertOk()
            ->assertJsonPath('data.code', $shipment->code)
            ->assertJsonMissingPath('data.receiver')
            ->assertJsonMissingPath('data.fee');
    }

    public function test_staff_roles_cannot_use_customer_api(): void
    {
        $this->getJson('/api/shipments', ['Authorization' => 'Bearer '.$this->token('taixe')])->assertForbidden();
    }
}
