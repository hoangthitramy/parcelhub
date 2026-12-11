@php
    $route = collect($shipment->planned_route)->map(fn ($id) => $routeOffices[$id]?->code);
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Phiếu gửi {{ $shipment->code }}</title>
    <style>
        @page { size: A6; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; font: 12px/1.4 "Be Vietnam Pro", system-ui, sans-serif; color: #000; background: #e5e7eb; }
        .sheet { width: 105mm; min-height: 148mm; margin: 16px auto; background: #fff; padding: 5mm; border: 1px solid #000; }
        .top { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #000; padding-bottom: 3mm; }
        .brand { font-weight: 800; font-size: 16px; }
        .svc { border: 2px solid #000; padding: 1mm 3mm; font-weight: 800; font-size: 14px; }
        .bar { text-align: center; padding: 3mm 0 2mm; border-bottom: 1px dashed #000; }
        .bar svg { width: 100%; height: 16mm; }
        .code { font: 700 15px ui-monospace, Menlo, monospace; letter-spacing: 2px; }
        .dest { display: flex; border-bottom: 1px solid #000; }
        .dest div { padding: 2mm 0; }
        .dest .big { white-space: nowrap; font-size: 28px; font-weight: 800; letter-spacing: 1px; flex: 1; }
        .route { font: 600 10px ui-monospace, monospace; align-self: center; text-align: right; }
        .party { padding: 2mm 0; border-bottom: 1px solid #000; }
        .party b { display: block; font-size: 10px; text-transform: uppercase; letter-spacing: .5px; }
        .party .name { font-weight: 700; font-size: 13px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; border-bottom: 1px solid #000; }
        .grid div { padding: 2mm 0; }
        .grid div + div { border-left: 1px solid #000; padding-left: 3mm; }
        .grid b { display: block; font-size: 10px; text-transform: uppercase; }
        .cod { font-size: 18px; font-weight: 800; }
        .foot { font-size: 10px; padding-top: 2mm; display: flex; justify-content: space-between; }
        .actions { text-align: center; margin: 12px; }
        @media print { body { background: #fff; } .sheet { margin: 0; border: 0; } .actions { display: none; } }
    </style>
</head>
<body>
<div class="actions"><button onclick="window.print()">In phiếu</button></div>
<div class="sheet">
    <div class="top">
        <span class="brand">ParcelHub</span>
        <span class="svc">{{ $shipment->service->value === 'express' ? 'NHANH' : 'TIÊU CHUẨN' }}</span>
    </div>
    <div class="bar">
        {!! $barcode !!}
        <div class="code">{{ $shipment->code }}</div>
    </div>
    <div class="dest">
        <div class="big">{{ $shipment->destination->code }}</div>
        <div class="route">{{ $route->implode(' › ') }}</div>
    </div>
    <div class="party">
        <b>Người nhận</b>
        <div class="name">{{ $shipment->receiver_name }} · {{ $shipment->receiver_phone }}</div>
        <div>{{ $shipment->receiver_address }}</div>
    </div>
    <div class="party">
        <b>Người gửi</b>
        <div>{{ $shipment->sender_name }} · {{ $shipment->sender_phone }}</div>
        <div>{{ $shipment->sender_address }}</div>
    </div>
    <div class="grid">
        <div><b>Thu hộ</b><span class="cod">{{ number_format($shipment->codToCollect(), 0, ',', '.') }} đ</span></div>
        <div><b>Khối lượng</b>{{ number_format($shipment->chargeable_weight_grams, 0, ',', '.') }} g<br>{{ $shipment->content ?? 'Hàng hóa' }}</div>
    </div>
    <div class="foot">
        <span>Gửi {{ $shipment->created_at->format('d/m/Y H:i') }}</span>
        <span>Giao dự kiến {{ $shipment->predicted_delivery_at->format('d/m') }}</span>
    </div>
</div>
</body>
</html>
