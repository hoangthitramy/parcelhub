<?php

namespace App\Http\Controllers;

use App\Enums\TaskType;
use App\Models\Shipment;
use App\Models\Task;
use App\Services\PostmanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Màn hình của bưu tá: lấy hàng, phát hàng, ghi nhận phát lỗi. */
class PostmanController extends Controller
{
    public function __construct(private readonly PostmanService $service) {}

    public function index(Request $request): View
    {
        $tasks = Task::with('shipment')
            ->where('postman_id', $request->user()->id)
            ->open()
            ->oldest()
            ->get()
            ->groupBy(fn (Task $t) => $t->type->value);

        $done = Task::with('shipment')
            ->where('postman_id', $request->user()->id)
            ->whereNotNull('completed_at')
            ->whereDate('completed_at', today())
            ->latest('completed_at')
            ->get();

        return view('postman.index', [
            'pickups' => $tasks->get(TaskType::Pickup->value, collect()),
            'deliveries' => $tasks->get(TaskType::Delivery->value, collect()),
            'done' => $done,
            'reasons' => PostmanService::FAILURE_REASONS,
            'held' => Shipment::codHeld()->where('cod_collected_by', $request->user()->id)->orderBy('cod_collected_at')->get(),
        ]);
    }

    public function pickup(Request $request, Task $task): RedirectResponse
    {
        $shipment = $this->service->completePickup($task, $request->user());

        return back()->with('success', "Đã lấy hàng {$shipment->code}. Mang về bưu cục để nhập.");
    }

    public function deliver(Request $request, Task $task): RedirectResponse
    {
        $shipment = $this->service->deliver($task, $request->user());

        return back()->with('success', "Đã phát thành công {$shipment->code}.");
    }

    public function fail(Request $request, Task $task): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(PostmanService::FAILURE_REASONS))],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        $shipment = $this->service->failDelivery($task, $request->user(), $data['reason'], $data['note'] ?? null);

        return back()->with('success', $shipment->is_return
            ? "Bưu gửi {$shipment->code} đã chuyển hoàn về người gửi."
            : "Đã ghi nhận phát không thành công {$shipment->code}.");
    }
}
