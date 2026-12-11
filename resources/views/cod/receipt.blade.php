<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Phiếu nộp tiền {{ $remittance->code }}</title>
    <style>
        body { margin: 0; font: 13px/1.5 "Be Vietnam Pro", system-ui, sans-serif; color: #000; background: #e5e7eb; }
        .sheet { width: 148mm; margin: 16px auto; background: #fff; padding: 10mm; border: 1px solid #000; }
        h1 { font-size: 18px; text-align: center; margin: 0 0 2px; text-transform: uppercase; }
        .sub { text-align: center; margin-bottom: 14px; }
        dl { display: grid; grid-template-columns: 120px 1fr; gap: 4px 10px; margin: 0 0 12px; }
        dt { color: #444; }
        dd { margin: 0; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 4px 6px; text-align: left; }
        td.num, th.num { text-align: right; }
        tfoot td { font-weight: 700; }
        .sign { display: grid; grid-template-columns: 1fr 1fr; text-align: center; margin-top: 24px; }
        .sign span { display: block; font-style: italic; font-size: 11px; margin-bottom: 48px; }
        .actions { text-align: center; margin: 12px; }
        @media print { body { background: #fff; } .sheet { margin: 0; border: 0; } .actions { display: none; } }
    </style>
</head>
<body>
<div class="actions"><button onclick="window.print()">In phiếu</button></div>
<div class="sheet">
    <h1>Phiếu nộp tiền thu hộ</h1>
    <div class="sub">Số {{ $remittance->code }} · {{ $remittance->created_at->format('H:i, d/m/Y') }}</div>
    <dl>
        <dt>Bưu cục</dt><dd>{{ $remittance->office->name }}</dd>
        <dt>Bưu tá nộp</dt><dd>{{ $remittance->postman->name }}</dd>
        <dt>Người nhận tiền</dt><dd>{{ $remittance->receiver->name }}</dd>
        @if ($remittance->note)<dt>Ghi chú</dt><dd>{{ $remittance->note }}</dd>@endif
    </dl>
    <table>
        <thead><tr><th>#</th><th>Mã vận đơn</th><th>Thu lúc</th><th class="num">Số tiền (đ)</th></tr></thead>
        <tbody>
            @foreach ($remittance->shipments->sortBy('cod_collected_at')->values() as $i => $s)
                <tr><td>{{ $i + 1 }}</td><td>{{ $s->code }}</td><td>{{ $s->cod_collected_at->format('H:i d/m') }}</td><td class="num">{{ number_format($s->cod_amount, 0, ',', '.') }}</td></tr>
            @endforeach
        </tbody>
        <tfoot><tr><td colspan="3">Tổng cộng ({{ $remittance->shipments_count }} đơn)</td><td class="num">{{ number_format($remittance->amount, 0, ',', '.') }}</td></tr></tfoot>
    </table>
    <div class="sign">
        <div><strong>Người nộp</strong><span>(ký, ghi rõ họ tên)</span>{{ $remittance->postman->name }}</div>
        <div><strong>Người nhận</strong><span>(ký, ghi rõ họ tên)</span>{{ $remittance->receiver->name }}</div>
    </div>
</div>
</body>
</html>
