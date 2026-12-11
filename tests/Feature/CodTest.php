<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Services\AssignmentService;
use App\Services\CodService;
use App\Services\PostmanService;
use App\Services\ShipmentService;
use App\Support\DomainException;
use Tests\TestCase;

class CodTest extends TestCase
{
    /** Đơn nhận tại quầy Cầu Giấy, phát ngay trong nội thành, bưu tá thu tiền. */
    private function deliverCod(int $amount, ?string $staff = 'tiepnhan'): Shipment
    {
        $shipment = app(ShipmentService::class)->create(
            $this->shipmentInput('HN-CG', 'HN-CG', ['cod_amount' => $amount]),
            $this->user($staff),
        );
        $task = app(AssignmentService::class)->assignDelivery($shipment, $this->user('buuta'), $this->user('admin'));

        return app(PostmanService::class)->deliver($task, $this->user('buuta'));
    }

    public function test_postman_holds_cash_after_delivery_until_remitted(): void
    {
        Shipment::codHeld()->update(['cod_collected_at' => null]); // bỏ dữ liệu mẫu cho dễ đếm
        $a = $this->deliverCod(300_000);
        $b = $this->deliverCod(450_000);

        $this->assertNotNull($a->cod_collected_at);
        $this->assertSame(750_000, app(CodService::class)->outstanding($this->office('HN-CG'))
            ->firstWhere('postman.email', 'buuta@parcelhub.test')['amount']);

        $remittance = app(CodService::class)->remit($this->user('buuta'), $this->user('buucuc.cg'), 750_000);

        $this->assertSame(2, $remittance->shipments_count);
        $this->assertSame($remittance->id, $a->fresh()->cod_remittance_id);
        $this->assertSame($remittance->id, $b->fresh()->cod_remittance_id);
        $this->assertSame(0, Shipment::codHeld()->where('cod_collected_by', $this->user('buuta')->id)->count());
    }

    public function test_counted_amount_must_match_the_book(): void
    {
        Shipment::codHeld()->update(['cod_collected_at' => null]);
        $this->deliverCod(500_000);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('thiếu');
        app(CodService::class)->remit($this->user('buuta'), $this->user('buucuc.cg'), 450_000);
    }

    public function test_only_staff_of_the_same_office_can_receive(): void
    {
        $this->deliverCod(200_000);

        $this->expectException(DomainException::class);
        app(CodService::class)->remit($this->user('buuta'), $this->user('buucuc.q1'), 200_000);
    }

    public function test_returned_parcel_does_not_collect_cod(): void
    {
        $shipment = $this->deliverCod(0);
        $shipment->update(['is_return' => true, 'cod_amount' => 600_000]);

        $this->assertSame(0, $shipment->codToCollect());
    }

    public function test_hub_staff_remits_through_the_web(): void
    {
        Shipment::codHeld()->update(['cod_collected_at' => null]);
        $this->deliverCod(350_000);
        $postman = $this->user('buuta');

        $this->actingAs($this->user('buucuc.cg'))->get('/cod')->assertOk()->assertSee('350.000 đ');
        $this->post("/cod/postmen/{$postman->id}", ['amount' => 350_000])->assertRedirect()->assertSessionHas('success');
        $this->actingAs($this->user('buuta'))->get('/cod')->assertForbidden();
    }
}
