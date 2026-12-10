<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\ShipmentStatus;
use App\Enums\TaskType;
use App\Enums\TripStatus;
use App\Models\NetworkLink;
use App\Models\Shipment;
use App\Models\Task;
use App\Models\Trip;
use App\Models\User;
use App\Support\DomainException;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Giao việc thu gom / phát cho bưu tá và lập chuyến xe cho tài xế.
 */
class AssignmentService
{
    public function __construct(private readonly ShipmentService $shipments) {}

    public function assignPickup(Shipment $shipment, User $postman, User $admin): Task
    {
        $this->ensurePostman($postman, $shipment->origin_office_id);

        return DB::transaction(function () use ($shipment, $postman, $admin) {
            $locked = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ShipmentStatus::Created) {
                throw new DomainException("Bưu gửi {$locked->code} không ở trạng thái chờ thu gom.");
            }

            $this->closeOpenTasks($locked, TaskType::Pickup);

            $task = $locked->tasks()->create([
                'postman_id' => $postman->id,
                'assigned_by' => $admin->id,
                'type' => TaskType::Pickup,
            ]);

            $this->shipments->log($locked, 'Đã phân công bưu tá '.$postman->name.' đến lấy hàng', $admin, $locked->origin_office_id);

            return $task;
        });
    }

    public function assignDelivery(Shipment $shipment, User $postman, User $admin): Task
    {
        $this->ensurePostman($postman, $shipment->destination_office_id);

        return DB::transaction(function () use ($shipment, $postman, $admin) {
            $locked = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ShipmentStatus::AtOffice || ! $locked->isAtDestination()) {
                throw new DomainException("Bưu gửi {$locked->code} chưa về đến bưu cục phát.");
            }

            $task = $locked->tasks()->create([
                'postman_id' => $postman->id,
                'assigned_by' => $admin->id,
                'type' => TaskType::Delivery,
            ]);

            $locked->update(['status' => ShipmentStatus::OutForDelivery]);
            $this->shipments->log($locked, 'Bưu tá '.$postman->name.' đang đi phát', $admin, $locked->current_office_id);

            return $task;
        });
    }

    public function scheduleTrip(int $fromOfficeId, int $toOfficeId, User $driver, string $plate, CarbonInterface $scheduledAt, User $admin): Trip
    {
        if ($driver->role !== Role::Driver || ! $driver->is_active) {
            throw new DomainException('Người được chọn không phải tài xế đang hoạt động.');
        }

        $linkExists = NetworkLink::where('from_office_id', $fromOfficeId)
            ->where('to_office_id', $toOfficeId)
            ->where('is_active', true)
            ->exists();

        if (! $linkExists) {
            throw new DomainException('Không có tuyến vận chuyển trực tiếp giữa hai điểm này.');
        }

        return Trip::create([
            'code' => 'CX'.now()->format('ymd').strtoupper(Str::random(4)),
            'driver_id' => $driver->id,
            'from_office_id' => $fromOfficeId,
            'to_office_id' => $toOfficeId,
            'vehicle_plate' => strtoupper($plate),
            'status' => TripStatus::Scheduled,
            'scheduled_at' => $scheduledAt,
            'assigned_by' => $admin->id,
        ]);
    }

    private function ensurePostman(User $postman, int $officeId): void
    {
        if ($postman->role !== Role::Postman || ! $postman->is_active) {
            throw new DomainException('Người được chọn không phải bưu tá đang hoạt động.');
        }

        if ($postman->office_id !== $officeId) {
            throw new DomainException('Bưu tá phải thuộc bưu cục phụ trách bưu gửi này.');
        }
    }

    private function closeOpenTasks(Shipment $shipment, TaskType $type): void
    {
        $shipment->tasks()->open()->where('type', $type)
            ->update(['completed_at' => now(), 'result' => 'reassigned']);
    }
}
