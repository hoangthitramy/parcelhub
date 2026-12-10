@php
    $steps = [['Tạo đơn', 'clipboard'], ['Lấy hàng', 'bike'], ['Vận chuyển', 'truck'], ['Đang phát', 'map-pin'], [$status === \App\Enums\ShipmentStatus::Returned ? 'Đã hoàn' : 'Đã giao', 'package-check']];
    $current = $status->step();
    $final = in_array($status, [\App\Enums\ShipmentStatus::Delivered, \App\Enums\ShipmentStatus::Returned], true);
@endphp
<div @class(['stepper', 'failed' => $status === \App\Enums\ShipmentStatus::Cancelled])>
    @foreach ($steps as $i => [$label, $icon])
        <div @class(['step', 'done' => $i < $current || ($final && $i === $current), 'current' => $i === $current && ! $final])>
            <span class="chip"><x-icon :name="$i < $current || ($final && $i === $current) ? 'check' : $icon" :size="16" /></span>
            <span>{{ $label }}</span>
        </div>
    @endforeach
</div>
