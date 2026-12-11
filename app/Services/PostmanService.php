<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Enums\TaskType;
use App\Models\Shipment;
use App\Models\Task;
use App\Models\User;
use App\Support\DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Việc của bưu tá: lấy hàng, phát hàng, phát không thành công và chuyển hoàn.
 */
class PostmanService
{
    /** Sau số lần phát không thành công này, bưu gửi được chuyển hoàn. */
    public const MAX_FAILED_ATTEMPTS = 3;

    public const FAILURE_REASONS = [
        'not_home' => 'Người nhận vắng nhà',
        'no_answer' => 'Không liên lạc được',
        'refused' => 'Người nhận từ chối nhận',
        'wrong_address' => 'Sai địa chỉ',
        'reschedule' => 'Hẹn phát lại',
    ];

    public function __construct(
        private readonly ShipmentService $shipments,
        private readonly RoutePlanner $planner,
    ) {}

    public function completePickup(Task $task, User $postman): Shipment
    {
        return DB::transaction(function () use ($task, $postman) {
            $task = $this->lockOpenTask($task, $postman, TaskType::Pickup);
            $shipment = Shipment::whereKey($task->shipment_id)->lockForUpdate()->firstOrFail();

            if ($shipment->status !== ShipmentStatus::Created) {
                throw new DomainException('Bưu gửi không còn ở trạng thái chờ thu gom.');
            }

            $shipment->update(['status' => ShipmentStatus::PickedUp]);
            $task->update(['result' => 'done', 'completed_at' => now()]);
            $this->shipments->log($shipment, 'Bưu tá '.$postman->name.' đã lấy hàng', $postman, $shipment->origin_office_id);

            return $shipment;
        });
    }

    public function deliver(Task $task, User $postman): Shipment
    {
        return DB::transaction(function () use ($task, $postman) {
            $task = $this->lockOpenTask($task, $postman, TaskType::Delivery);
            $shipment = $this->lockOutForDelivery($task);

            $final = $shipment->is_return ? ShipmentStatus::Returned : ShipmentStatus::Delivered;

            $shipment->update([
                'status' => $final,
                'delivered_at' => now(),
                'current_office_id' => null,
                // Tiền thu hộ nằm trong tay bưu tá cho tới khi nộp về bưu cục.
                'cod_collected_at' => $shipment->codToCollect() > 0 ? now() : null,
                'cod_collected_by' => $shipment->codToCollect() > 0 ? $postman->id : null,
            ]);
            $task->update(['result' => 'done', 'completed_at' => now()]);

            $this->shipments->log(
                $shipment,
                $shipment->is_return ? 'Đã hoàn trả hàng cho người gửi' : 'Phát thành công, người nhận đã ký nhận',
                $postman,
                $shipment->destination_office_id,
            );

            return $shipment;
        });
    }

    /** Ghi nhận một lần phát lỗi; đủ MAX_FAILED_ATTEMPTS lần thì chuyển hoàn. */
    public function failDelivery(Task $task, User $postman, string $reasonKey, ?string $note = null): Shipment
    {
        if (! isset(self::FAILURE_REASONS[$reasonKey])) {
            throw new DomainException('Lý do không hợp lệ.');
        }

        $reason = self::FAILURE_REASONS[$reasonKey].($note ? ' ('.$note.')' : '');

        return DB::transaction(function () use ($task, $postman, $reason) {
            $task = $this->lockOpenTask($task, $postman, TaskType::Delivery);
            $shipment = $this->lockOutForDelivery($task);

            $attempts = $shipment->failed_attempts + 1;
            $task->update(['result' => 'failed', 'failure_reason' => $reason, 'completed_at' => now()]);

            $shipment->update([
                'status' => ShipmentStatus::AtOffice,
                'failed_attempts' => $attempts,
                'current_office_id' => $shipment->destination_office_id,
            ]);
            $this->shipments->log($shipment, "Phát không thành công lần {$attempts}: {$reason}", $postman, $shipment->destination_office_id);

            if ($attempts >= self::MAX_FAILED_ATTEMPTS && ! $shipment->is_return) {
                $this->startReturn($shipment, $postman);
            }

            return $shipment;
        });
    }

    /** Đảo chiều bưu gửi: bưu cục phát trở thành điểm đi, người gửi trở thành người nhận. */
    private function startReturn(Shipment $shipment, User $actor): void
    {
        $plan = $this->planner->plan($shipment->destination_office_id, $shipment->origin_office_id, $shipment->service, includePickup: false);

        $shipment->update([
            'is_return' => true,
            'failed_attempts' => 0,
            'origin_office_id' => $shipment->destination_office_id,
            'destination_office_id' => $shipment->origin_office_id,
            'sender_name' => $shipment->receiver_name,
            'sender_phone' => $shipment->receiver_phone,
            'sender_address' => $shipment->receiver_address,
            'receiver_name' => $shipment->sender_name,
            'receiver_phone' => $shipment->sender_phone,
            'receiver_address' => $shipment->sender_address,
            'planned_route' => $plan['route'],
            'predicted_delivery_at' => $plan['predicted_at'],
        ]);

        $this->shipments->log($shipment, 'Phát không thành công '.self::MAX_FAILED_ATTEMPTS.' lần, chuyển hoàn về người gửi', $actor, $shipment->current_office_id);
    }

    private function lockOpenTask(Task $task, User $postman, TaskType $type): Task
    {
        $locked = Task::whereKey($task->id)->lockForUpdate()->firstOrFail();

        if ($locked->postman_id !== $postman->id) {
            throw new DomainException('Công việc này không được giao cho bạn.');
        }
        if ($locked->type !== $type || $locked->completed_at !== null) {
            throw new DomainException('Công việc đã được xử lý.');
        }

        return $locked;
    }

    private function lockOutForDelivery(Task $task): Shipment
    {
        $shipment = Shipment::whereKey($task->shipment_id)->lockForUpdate()->firstOrFail();

        if ($shipment->status !== ShipmentStatus::OutForDelivery) {
            throw new DomainException('Bưu gửi không ở trạng thái đang phát.');
        }

        return $shipment;
    }
}
