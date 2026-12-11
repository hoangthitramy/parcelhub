@extends('layouts.app')
@section('title', 'Tổng quan')

@php
    use App\Support\Money;
    $pct = fn ($v) => $v === null ? '—' : number_format($v, 1, ',', '.').'%';
    $daily = collect($report['daily']);

    // Biểu đồ cột (số bưu gửi) + đường (doanh thu), vẽ bằng SVG thuần.
    $W = 760; $H = 260; $padL = 36; $padR = 56; $padT = 16; $padB = 28;
    $plotW = $W - $padL - $padR; $plotH = $H - $padT - $padB;
    $n = max(1, $daily->count());
    $maxCount = max(1, $daily->max('count'));
    $maxCount = (int) ceil($maxCount / 4) * 4;
    $maxRev = max(1, $daily->max('revenue'));
    $step = $plotW / $n;
    $barW = min(28, $step * 0.56);
    $x = fn ($i) => $padL + $step * $i + $step / 2;
    $yCount = fn ($v) => $padT + $plotH - $v / $maxCount * $plotH;
    $yRev = fn ($v) => $padT + $plotH - $v / $maxRev * $plotH * 0.92;
    $line = $daily->values()->map(fn ($d, $i) => round($x($i), 1).','.round($yRev($d['revenue']), 1))->implode(' ');
    $labelEvery = $n > 16 ? 3 : ($n > 8 ? 2 : 1);

    // Biểu đồ vành khuyên theo trạng thái.
    $palette = ['#f59e0b', '#38bdf8', '#8b5cf6', '#a78bfa', '#1d4ed8', '#f97316', '#059669', '#94a3b8', '#ef4444'];
    $statusRows = collect($report['by_status'])->map(fn ($v, $label) => ['label' => $label, 'value' => $v])->values()
        ->map(fn ($r, $i) => $r + ['color' => $palette[$i]])->filter(fn ($r) => $r['value'] > 0)->values();
    $total = max(1, $statusRows->sum('value'));
    $C = 2 * M_PI * 52; $offset = 0;
    $maxFail = max(1, $report['failure_reasons']->max() ?? 1);
    $maxOffice = max(1, $report['top_offices']->max('volume'));
@endphp

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Báo cáo vận hành</div>
        <h1>Tổng quan</h1>
        <p>{{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}</p>
    </div>
    <nav class="tabs">
        @foreach ([7, 14, 30] as $d)
            <a href="{{ route('admin.reports', ['days' => $d]) }}" @class(['active' => $days === $d])>{{ $d }} ngày</a>
        @endforeach
    </nav>
</div>

<div class="grid grid-4" style="margin-bottom:18px">
    <div class="card stat"><span class="chip chip-blue"><x-icon name="box" /></span><div><div class="stat-label">Bưu gửi nhận</div><div class="stat-value">{{ number_format($report['total'], 0, ',', '.') }}</div><div class="stat-note">{{ number_format($report['delivered'], 0, ',', '.') }} đã giao trong kỳ</div></div></div>
    <div class="card stat"><span class="chip chip-green"><x-icon name="wallet" /></span><div><div class="stat-label">Doanh thu cước</div><div class="stat-value">{{ Money::vnd($report['revenue']) }}</div><div class="stat-note">Thu hộ {{ Money::vnd($report['cod_total']) }}</div></div></div>
    <div class="card stat"><span class="chip chip-violet"><x-icon name="clock" /></span><div><div class="stat-label">Giao đúng hẹn</div><div class="stat-value">{{ $pct($report['on_time_rate']) }}</div><div class="meter" style="margin-top:8px;width:120px"><span style="width:{{ $report['on_time_rate'] ?? 0 }}%;background:var(--violet)"></span></div></div></div>
    <div class="card stat"><span class="chip chip-orange"><x-icon name="bike" /></span><div><div class="stat-label">Phát thành công lần đầu</div><div class="stat-value">{{ $pct($report['delivery_success_rate']) }}</div><div class="meter" style="margin-top:8px;width:120px"><span style="width:{{ $report['delivery_success_rate'] ?? 0 }}%;background:var(--accent)"></span></div></div></div>
</div>

<div class="split" style="grid-template-columns:minmax(0,1fr) 320px">
    <div class="card">
        <div class="card-head">
            <div><h2>Sản lượng và doanh thu theo ngày</h2><p>Theo ngày tạo bưu gửi, không tính đơn hủy</p></div>
            <div class="legend"><span><i style="background:var(--brand)"></i>Bưu gửi</span><span><i style="background:var(--accent)"></i>Doanh thu</span></div>
        </div>
        <div class="card-body">
            <svg class="chart" viewBox="0 0 {{ $W }} {{ $H }}" role="img" aria-label="Biểu đồ sản lượng và doanh thu theo ngày">
                @for ($g = 0; $g <= 4; $g++)
                    @php($gy = $padT + $plotH * $g / 4)
                    <line class="grid-line" x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ $gy }}" y2="{{ $gy }}" />
                    <text x="{{ $padL - 8 }}" y="{{ $gy + 4 }}" text-anchor="end">{{ $maxCount * (4 - $g) / 4 }}</text>
                    <text x="{{ $W - $padR + 8 }}" y="{{ $gy + 4 }}">{{ number_format($maxRev / 0.92 * (4 - $g) / 4 / 1000, 0, ',', '.') }}k</text>
                @endfor
                @foreach ($daily->values() as $i => $d)
                    <rect class="bar" x="{{ round($x($i) - $barW / 2, 1) }}" y="{{ round($yCount($d['count']), 1) }}" width="{{ round($barW, 1) }}" height="{{ round($padT + $plotH - $yCount($d['count']), 1) }}" rx="4"><title>{{ $d['date'] }}: {{ $d['count'] }} bưu gửi · {{ Money::vnd($d['revenue']) }}</title></rect>
                    @if ($i % $labelEvery === 0)<text x="{{ round($x($i), 1) }}" y="{{ $H - 8 }}" text-anchor="middle">{{ $d['date'] }}</text>@endif
                @endforeach
                <polyline class="line" points="{{ $line }}" />
                @foreach ($daily->values() as $i => $d)
                    <circle class="line-dot" cx="{{ round($x($i), 1) }}" cy="{{ round($yRev($d['revenue']), 1) }}" r="3" />
                @endforeach
            </svg>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div class="title"><x-icon name="zap" /><h2>Đang diễn ra</h2></div></div>
        @foreach ([
            ['truck', 'blue', 'Chuyến xe đang chạy', $live['trips'], $live['scheduled'].' chuyến chờ xuất bến'],
            ['bike', 'orange', 'Bưu gửi đang đi phát', $live['delivering'], null],
            ['clipboard', 'amber', 'Đơn chờ phân công lấy hàng', $live['unassigned'], null],
            ['alert', 'red', 'Đơn quá hạn dự kiến', $live['late'], 'chưa giao, đã qua giờ hẹn'],
            ['wallet', 'green', 'Thu hộ bưu tá chưa nộp', \App\Support\Money::vnd($live['cod_held']), null],
        ] as [$icon, $tone, $label, $value, $note])
            <div class="task-card" style="padding:14px 20px;align-items:center">
                <span class="chip chip-sm chip-{{ $tone }}"><x-icon :name="$icon" :size="15" /></span>
                <div><div>{{ $label }}</div>@if ($note)<div class="cell-sub">{{ $note }}</div>@endif</div>
                <strong style="font-size:18px">{{ $value }}</strong>
            </div>
        @endforeach
        <div class="card-foot"><a href="{{ route('admin.assignments') }}" class="btn btn-primary btn-sm btn-block">Đi tới phân công <x-icon name="arrow-right" :size="14" /></a></div>
    </div>
</div>

<div class="grid grid-3" style="margin-top:18px;align-items:start">
    <div class="card">
        <div class="card-head"><h2>Trạng thái bưu gửi</h2></div>
        <div class="card-body donut-wrap">
            <svg width="140" height="140" viewBox="0 0 140 140" role="img" aria-label="Tỷ lệ bưu gửi theo trạng thái">
                <g transform="rotate(-90 70 70)">
                    @foreach ($statusRows as $row)
                        @php($len = $row['value'] / $total * $C)
                        <circle cx="70" cy="70" r="52" fill="none" stroke="{{ $row['color'] }}" stroke-width="18" stroke-dasharray="{{ round($len, 2) }} {{ round($C - $len, 2) }}" stroke-dashoffset="{{ round(-$offset, 2) }}" />
                        @php($offset += $len)
                    @endforeach
                </g>
                <text x="70" y="68" text-anchor="middle" style="font-size:22px;font-weight:700;fill:var(--ink)">{{ $report['total'] }}</text>
                <text x="70" y="86" text-anchor="middle" style="font-size:11px;fill:var(--ink-3)">bưu gửi</text>
            </svg>
            <div class="donut-legend">
                @foreach ($statusRows as $row)
                    <div><i style="background:{{ $row['color'] }}"></i><span>{{ $row['label'] }}</span><strong>{{ $row['value'] }}</strong></div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h2>Lý do phát không thành công</h2></div>
        <div class="card-body stack-sm">
            @forelse ($report['failure_reasons'] as $reason => $count)
                <div>
                    <div class="row-between small"><span>{{ $reason }}</span><strong>{{ $count }}</strong></div>
                    <div class="meter" style="margin-top:5px"><span style="width:{{ round($count / $maxFail * 100) }}%;background:var(--red)"></span></div>
                </div>
            @empty
                <p class="muted">Không có lượt phát lỗi trong kỳ.</p>
            @endforelse
        </div>
        @if ($report['incidents']->isNotEmpty())
            <div class="card-foot">
                <div class="small faint" style="margin-bottom:6px">Sự cố trên đường</div>
                @foreach ($report['incidents'] as $i)
                    <div class="row-between small"><span>{{ $i['label'] }}</span><span><strong>{{ $i['total'] }}</strong> lần · {{ $i['delay'] }} phút</span></div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card-head"><h2>Bưu cục nhận nhiều hàng nhất</h2></div>
        <div class="card-body stack-sm">
            @foreach ($report['top_offices'] as $i => $office)
                <div>
                    <div class="row-between small"><span><span class="faint">{{ $i + 1 }}.</span> {{ $office->name }}</span><strong>{{ $office->volume }}</strong></div>
                    <div class="meter" style="margin-top:5px"><span style="width:{{ round($office->volume / $maxOffice * 100) }}%"></span></div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
