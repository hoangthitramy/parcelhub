<?php

namespace Tests\Feature;

use App\Enums\BagStatus;
use App\Enums\ShipmentStatus;
use App\Enums\TripStatus;
use App\Models\Shipment;
use App\Models\Trip;
use App\Models\User;
use App\Services\AssignmentService;
use App\Services\HubService;
use App\Services\PostmanService;
use App\Services\ShipmentService;
use App\Services\TripService;
use App\Support\DomainException;
use Tests\TestCase;

/** Đi trọn vòng đời bưu gửi qua các use case của 6 tác nhân. */
class ShipmentLifecycleTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->user('admin');
    }

    public function test_shipment_travels_from_hanoi_to_saigon_and_is_delivered(): void
    {
        $shipment = app(ShipmentService::class)->create($this->shipmentInput(), $this->user('khachhang'));

        $this->assertSame(ShipmentStatus::Created, $shipment->status);
        $this->assertSame(40_000, $shipment->total_fee);
        $this->assertCount(5, $shipment->planned_route);

        // Thu gom và nhập bưu cục gốc.
        $task = app(AssignmentService::class)->assignPickup($shipment, $this->user('buuta'), $this->admin);
        app(PostmanService::class)->completePickup($task, $this->user('buuta'));
        app(HubService::class)->receiveShipment($shipment->code, $this->user('buucuc.cg'));
        $this->assertSame(ShipmentStatus::AtOffice, $shipment->fresh()->status);

        // Bốn chặng: Cầu Giấy → TT Hà Nội → TT Đà Nẵng → TT TP.HCM → Quận 1.
        $staff = ['HN-CG' => 'buucuc.cg', 'HUB-HN' => 'buucuc', 'HUB-DN' => 'buucuc.dn', 'HUB-HCM' => 'buucuc.hcm', 'HCM-Q1' => 'buucuc.q1'];
        $codes = ['HN-CG', 'HUB-HN', 'HUB-DN', 'HUB-HCM', 'HCM-Q1'];

        for ($i = 0; $i < 4; $i++) {
            $this->moveOneHop($shipment->fresh(), $this->user($staff[$codes[$i]]), $this->user($staff[$codes[$i + 1]]), withIncident: $i === 1);
            $this->assertSame($this->office($codes[$i + 1])->id, $shipment->fresh()->current_office_id);
        }

        $shipment->refresh();
        $this->assertTrue($shipment->isAtDestination());
        $this->assertNull($shipment->nextHopId());

        // Phát thành công.
        $task = app(AssignmentService::class)->assignDelivery($shipment, $this->user('buuta.q1'), $this->admin);
        app(PostmanService::class)->deliver($task, $this->user('buuta.q1'));

        $shipment->refresh();
        $this->assertSame(ShipmentStatus::Delivered, $shipment->status);
        $this->assertNotNull($shipment->delivered_at);
        $this->assertStringContainsString('Phát thành công', $shipment->events->last()->description);
        $this->assertStringNotContainsString($shipment->receiver_name, $shipment->events->last()->description);
    }

    public function test_incident_pushes_back_predicted_delivery_of_shipments_on_board(): void
    {
        $shipment = app(ShipmentService::class)->create($this->shipmentInput(), $this->user('tiepnhan'));
        $before = $shipment->predicted_delivery_at;

        $trip = $this->loadOnTrip($shipment, $this->user('buucuc.cg'));
        app(TripService::class)->depart($trip, $this->user('taixe'));
        app(TripService::class)->reportIncident($trip, $this->user('taixe'), 'breakdown', 90, 'Thủng lốp');

        $this->assertEquals($before->addMinutes(90), $shipment->fresh()->predicted_delivery_at);
        $this->assertSame(1, $trip->incidents()->count());
    }

    public function test_three_failed_attempts_turn_the_shipment_into_a_return(): void
    {
        $service = app(ShipmentService::class);
        $shipment = $service->create($this->shipmentInput('HN-CG', 'HN-CG'), $this->user('tiepnhan'));
        $postman = $this->user('buuta');

        foreach ([1, 2, 3] as $attempt) {
            $task = app(AssignmentService::class)->assignDelivery($shipment->fresh(), $postman, $this->admin);
            app(PostmanService::class)->failDelivery($task, $postman, 'not_home');
        }

        $shipment->refresh();
        $this->assertTrue($shipment->is_return);
        $this->assertSame(ShipmentStatus::AtOffice, $shipment->status);
        $this->assertSame('Nguyễn Văn An', $shipment->receiver_name, 'người gửi trở thành người nhận khi chuyển hoàn');
        $this->assertSame(3, $shipment->tasks()->where('result', 'failed')->count());

        $task = app(AssignmentService::class)->assignDelivery($shipment, $postman, $this->admin);
        app(PostmanService::class)->deliver($task, $postman);
        $this->assertSame(ShipmentStatus::Returned, $shipment->fresh()->status);
    }

    public function test_customer_can_cancel_only_before_pickup(): void
    {
        $customer = $this->user('khachhang');
        $service = app(ShipmentService::class);

        $first = $service->create($this->shipmentInput(), $customer);
        $service->cancel($first, $customer, 'Đổi ý');
        $this->assertSame(ShipmentStatus::Cancelled, $first->fresh()->status);

        $second = $service->create($this->shipmentInput(), $customer);
        $task = app(AssignmentService::class)->assignPickup($second, $this->user('buuta'), $this->admin);
        app(PostmanService::class)->completePickup($task, $this->user('buuta'));

        $this->expectException(DomainException::class);
        $service->cancel($second->fresh(), $customer);
    }

    public function test_editing_recalculates_fee_and_route(): void
    {
        $customer = $this->user('khachhang');
        $service = app(ShipmentService::class);
        $shipment = $service->create($this->shipmentInput(), $customer);

        $updated = $service->update($shipment, $this->shipmentInput('HN-CG', 'HN-HK', ['weight_grams' => 400, 'length_cm' => 0]), $customer);

        $this->assertSame(16_500, $updated->total_fee);
        $this->assertCount(3, $updated->planned_route);
    }

    public function test_receptionist_cannot_accept_parcels_for_another_office(): void
    {
        $this->expectException(DomainException::class);
        app(ShipmentService::class)->create($this->shipmentInput('HCM-Q1', 'HN-CG'), $this->user('tiepnhan'));
    }

    public function test_bagging_rejects_shipment_going_another_direction(): void
    {
        $hub = app(HubService::class);
        $staff = $this->user('buucuc.cg');
        $shipment = app(ShipmentService::class)->create($this->shipmentInput('HN-CG', 'HN-CG'), $this->user('tiepnhan'));

        $bag = $hub->openBag($staff->office, $this->office('HUB-HN')->id, $staff);

        $this->expectExceptionMessage('sai hướng chia chọn');
        $hub->addToBag($bag, $shipment->code, $staff);
    }

    public function test_bag_cannot_be_handed_to_a_trip_in_another_direction(): void
    {
        $hub = app(HubService::class);
        $staff = $this->user('buucuc.cg');
        $shipment = app(ShipmentService::class)->create($this->shipmentInput(), $this->user('tiepnhan'));

        $bag = $hub->openBag($staff->office, $this->office('HUB-HN')->id, $staff);
        $hub->addToBag($bag, $shipment->code, $staff);
        $hub->sealBag($bag, $staff);

        $wrongTrip = app(AssignmentService::class)->scheduleTrip(
            $this->office('HUB-HN')->id, $this->office('HN-CG')->id, $this->user('taixe'), '29C-111.11', now(), $this->admin,
        );

        $this->expectException(DomainException::class);
        $hub->handOver($bag, $wrongTrip, $staff);
    }

    public function test_driver_cannot_operate_someone_elses_trip(): void
    {
        $shipment = app(ShipmentService::class)->create($this->shipmentInput(), $this->user('tiepnhan'));
        $trip = $this->loadOnTrip($shipment, $this->user('buucuc.cg'));

        $this->expectException(DomainException::class);
        app(TripService::class)->depart($trip, $this->user('taixe2'));
    }

    private function moveOneHop(Shipment $shipment, User $fromStaff, User $toStaff, bool $withIncident = false): void
    {
        $trip = $this->loadOnTrip($shipment, $fromStaff);
        $driver = $this->user('taixe');
        $trips = app(TripService::class);

        $trips->depart($trip, $driver);
        $this->assertSame(ShipmentStatus::InTransit, $shipment->fresh()->status);

        if ($withIncident) {
            $trips->reportIncident($trip, $driver, 'traffic', 30, 'Ùn tắc trên cao tốc');
        }

        $trips->arrive($trip, $driver);
        $this->assertSame(TripStatus::Arrived, $trip->fresh()->status);

        $bag = $trip->bags()->first();
        $this->assertSame(BagStatus::Arrived, $bag->status);
        app(HubService::class)->receiveBag($bag, $toStaff);
    }

    private function loadOnTrip(Shipment $shipment, User $staff): Trip
    {
        $hub = app(HubService::class);
        $next = $shipment->nextHopId();

        $bag = $hub->openBag($staff->office, $next, $staff);
        $hub->addToBag($bag, $shipment->code, $staff);
        $hub->sealBag($bag, $staff);

        $trip = app(AssignmentService::class)->scheduleTrip($staff->office_id, $next, $this->user('taixe'), '29C-123.45', now(), $this->admin);
        $hub->handOver($bag, $trip, $staff);

        return $trip;
    }
}
