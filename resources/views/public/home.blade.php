@extends('layouts.public')
@section('title', 'Tra cứu và tính cước')

@section('content')
<section class="hero" id="tra-cuu">
    <div class="wrap hero-inner">
        <div>
            <div class="eyebrow">Chuyển phát nhanh toàn quốc</div>
            <h1>Theo dõi bưu gửi <em>từng chặng</em>, biết trước ngày giao.</h1>
            <p class="lead">Mỗi đơn hàng được tính cước và lên tuyến ngay khi tạo. Bạn xem được hàng đang nằm ở bưu cục nào, đã qua những đâu và khi nào tới tay người nhận.</p>
            <form class="track-box" method="get" action="{{ route('track') }}">
                <div class="input-icon">
                    <x-icon name="search" />
                    <input name="code" placeholder="Nhập mã vận đơn, ví dụ PH26121012345" aria-label="Mã vận đơn" required>
                </div>
                <button class="btn btn-primary btn-lg">Tra cứu</button>
            </form>
            <div class="hero-points">
                <span><x-icon name="check" :size="16" />Cập nhật theo thời gian thực</span>
                <span><x-icon name="check" :size="16" />Bảo hiểm hàng giá trị cao</span>
                <span><x-icon name="check" :size="16" />Thu hộ COD</span>
            </div>
        </div>
        <div class="hero-card">
            <div class="row-between" style="margin-bottom:14px">
                <div class="row"><span class="chip chip-sm chip-blue"><x-icon name="truck" :size="16" /></span><strong>Hà Nội → TP. Hồ Chí Minh</strong></div>
                <span class="badge badge-info">Đang vận chuyển</span>
            </div>
            <div class="route-compact">
                <div class="leg"><span class="pin"></span><div><strong>Bưu cục Cầu Giấy</strong><div class="small faint">Đã lấy hàng · 08:40</div></div></div>
                <div class="leg hub"><span class="pin"></span><div><strong>TT khai thác Hà Nội</strong><div class="small faint">Đã chia chọn · 13:20</div></div></div>
                <div class="leg hub"><span class="pin"></span><div><strong>TT khai thác Đà Nẵng</strong><div class="small faint">Trên xe CX-0412 · dự kiến 07:30</div></div></div>
                <div class="leg hub"><span class="pin"></span><div><strong>TT khai thác TP.HCM</strong><div class="small faint">Dự kiến 23:30</div></div></div>
                <div class="leg"><span class="pin"></span><div><strong>Bưu cục Quận 1</strong><div class="small faint">Giao dự kiến trước 12:00, thứ Sáu</div></div></div>
            </div>
        </div>
    </div>
</section>

<div class="wrap">
    <div class="kpis">
        <div class="card"><strong>{{ number_format($stats['shipments'], 0, ',', '.') }}</strong><span>bưu gửi đã xử lý</span></div>
        <div class="card"><strong>{{ $stats['offices'] }}</strong><span>bưu cục và trung tâm khai thác</span></div>
        <div class="card"><strong>{{ $stats['provinces'] }} tỉnh</strong><span>trong mạng lưới hiện tại</span></div>
        <div class="card"><strong>{{ $stats['on_time'] }}%</strong><span>đơn giao đúng hoặc sớm hơn hẹn</span></div>
    </div>
</div>

<section class="section" id="tinh-cuoc">
    <div class="wrap">
        <div class="section-head">
            <h2>Tính cước trước khi gửi</h2>
            <p>Giá tính theo vùng và khối lượng quy đổi. Tuyến đi lấy theo mạng lưới đang chạy nên thời gian giao sát thực tế.</p>
        </div>
        <div class="split">
            <div class="card">
                <div class="card-body">
                    @include('partials.flash')
                    <form method="post" action="{{ route('quote') }}#tinh-cuoc" id="quote-form">
                        @csrf
                        <div class="form-section">
                            <div class="section-title"><span class="chip chip-sm chip-blue"><x-icon name="map-pin" :size="16" /></span><div><h3>Gửi từ đâu, đến đâu</h3></div></div>
                            <div class="form-grid">
                                <div class="field">
                                    <label for="origin">Bưu cục gửi</label>
                                    <select id="origin" name="origin_office_id" required>
                                        @foreach ($offices->groupBy(fn ($o) => $o->province) as $province => $group)
                                            <optgroup label="{{ $province }}">
                                                @foreach ($group as $o)
                                                    <option value="{{ $o->id }}" @selected(old('origin_office_id', request('origin_office_id')) == $o->id)>{{ $o->name }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="destination">Bưu cục nhận</label>
                                    <select id="destination" name="destination_office_id" required>
                                        @foreach ($offices->groupBy(fn ($o) => $o->province) as $province => $group)
                                            <optgroup label="{{ $province }}">
                                                @foreach ($group as $o)
                                                    <option value="{{ $o->id }}" @selected(old('destination_office_id', request('destination_office_id', $offices->last()->id)) == $o->id)>{{ $o->name }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-section">
                            <div class="section-title"><span class="chip chip-sm chip-orange"><x-icon name="box" :size="16" /></span><div><h3>Hàng hóa</h3></div></div>
                            <div class="form-grid">
                                <div class="field">
                                    <label for="weight">Khối lượng (gram)</label>
                                    <input id="weight" name="weight_grams" type="number" min="1" value="{{ old('weight_grams', request('weight_grams', 1200)) }}" required>
                                </div>
                                <div class="field">
                                    <label>Kích thước D × R × C (cm)</label>
                                    <div class="dims">
                                        <input name="length_cm" type="number" min="0" placeholder="Dài" value="{{ old('length_cm', request('length_cm')) }}" aria-label="Dài">
                                        <input name="width_cm" type="number" min="0" placeholder="Rộng" value="{{ old('width_cm', request('width_cm')) }}" aria-label="Rộng">
                                        <input name="height_cm" type="number" min="0" placeholder="Cao" value="{{ old('height_cm', request('height_cm')) }}" aria-label="Cao">
                                    </div>
                                </div>
                                <div class="field">
                                    <label for="cod">Tiền thu hộ (đ)</label>
                                    <input id="cod" name="cod_amount" type="number" min="0" step="1000" value="{{ old('cod_amount', request('cod_amount', 0)) }}">
                                </div>
                                <div class="field">
                                    <label for="declared">Giá trị khai báo (đ)</label>
                                    <input id="declared" name="declared_value" type="number" min="0" step="1000" value="{{ old('declared_value', request('declared_value', 0)) }}">
                                    <span class="hint">Từ 1.000.000 đ được bảo hiểm 0,5%.</span>
                                </div>
                            </div>
                        </div>
                        <div class="form-section">
                            <div class="section-title"><span class="chip chip-sm chip-violet"><x-icon name="zap" :size="16" /></span><div><h3>Dịch vụ</h3></div></div>
                            <div class="choice">
                                @foreach (\App\Enums\ServiceType::cases() as $s)
                                    <label>
                                        <input type="radio" name="service" value="{{ $s->value }}" @checked(old('service', request('service', 'standard')) === $s->value)>
                                        <span>{{ $s->label() }}<small>{{ $s->value === 'express' ? 'Ưu tiên khai thác, giá × 1,5' : 'Giá tốt, phù hợp hàng không gấp' }}</small></span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div style="margin-top:22px"><button class="btn btn-primary btn-lg">Tính cước <x-icon name="arrow-right" :size="16" /></button></div>
                    </form>
                </div>
            </div>

            <div class="card sticky">
                @isset($quote)
                    <div class="card-body stack">
                        <div>
                            <div class="stat-label">Tổng cước · {{ $service->label() }}</div>
                            <div class="result-total">{{ \App\Support\Money::vnd($quote['total_fee']) }}</div>
                            <div class="row small muted" style="margin-top:4px"><span class="tag">{{ $zoneLabel }}</span> tính theo {{ number_format($quote['chargeable_weight_grams'], 0, ',', '.') }} g</div>
                        </div>
                        <table class="fee-table">
                            <tr><td class="muted">Cước vận chuyển</td><td class="right">{{ \App\Support\Money::vnd($quote['shipping_fee']) }}</td></tr>
                            <tr><td class="muted">Phí thu hộ</td><td class="right">{{ \App\Support\Money::vnd($quote['cod_fee']) }}</td></tr>
                            <tr><td class="muted">Phí bảo hiểm</td><td class="right">{{ \App\Support\Money::vnd($quote['insurance_fee']) }}</td></tr>
                        </table>
                        <div class="row" style="padding:12px;border-radius:10px;background:var(--green-50);color:#065f46">
                            <x-icon name="clock" />
                            <div><strong>Giao dự kiến {{ $quote['predicted_at']->format('H:i, d/m') }}</strong><div class="small">khoảng {{ round($quote['total_hours']) }} giờ kể từ lúc tạo đơn</div></div>
                        </div>
                        <div>
                            <div class="stat-label" style="margin-bottom:10px">Tuyến đi qua {{ count($quote['route']) }} điểm</div>
                            <div class="route-compact">
                                @foreach ($quote['route'] as $id)
                                    @php($o = $routeOffices[$id])
                                    <div @class(['leg', 'hub' => $o->isHub()])><span class="pin"></span><div><strong>{{ $o->name }}</strong><div class="small faint">{{ $o->isHub() ? 'Trung tâm khai thác' : $o->province }}</div></div></div>
                                @endforeach
                            </div>
                        </div>
                        <a href="{{ route('login') }}" class="btn btn-primary btn-block">Tạo đơn với giá này</a>
                    </div>
                @else
                    <div class="empty" style="padding:56px 24px">
                        <div class="chip chip-blue"><x-icon name="calculator" /></div>
                        <strong>Chưa có báo giá</strong>
                        <span>Điền thông tin bên trái, kết quả gồm cước chi tiết, tuyến đi và ngày giao dự kiến.</span>
                    </div>
                @endisset
            </div>
        </div>
    </div>
</section>

<section class="section" id="dich-vu" style="background:var(--surface);border-top:1px solid var(--line)">
    <div class="wrap">
        <div class="section-head">
            <h2>Vận hành trên một hệ thống</h2>
            <p>Từ quầy nhận gửi tới bưu tá phát hàng, mọi khâu đều ghi nhận trên cùng một đơn.</p>
        </div>
        <div class="grid grid-3">
            <div class="card feature"><span class="chip chip-blue"><x-icon name="route" /></span><h3>Lên tuyến tự động</h3><p>Hệ thống chọn đường nhanh nhất qua các trung tâm khai thác. Tuyến nào tạm ngưng thì đơn mới tự đi đường khác.</p></div>
            <div class="card feature"><span class="chip chip-violet"><x-icon name="warehouse" /></span><h3>Chia chọn, đóng túi</h3><p>Bưu cục nhìn thấy ngay hàng nào đi hướng nào. Bỏ nhầm túi hay lên nhầm xe đều bị chặn lại.</p></div>
            <div class="card feature"><span class="chip chip-orange"><x-icon name="truck" /></span><h3>Theo dõi chuyến xe</h3><p>Tài xế báo sự cố trên đường, thời gian giao của toàn bộ hàng trên xe được cập nhật lại.</p></div>
            <div class="card feature"><span class="chip chip-green"><x-icon name="bike" /></span><h3>Phát hàng, thu hộ</h3><p>Bưu tá xác nhận phát hoặc ghi lý do không phát được. Sau 3 lần không thành công, đơn tự chuyển hoàn.</p></div>
            <div class="card feature"><span class="chip chip-amber"><x-icon name="shield" /></span><h3>Bảo vệ thông tin</h3><p>Trang tra cứu công khai chỉ hiện hành trình, tên người nhận được che và không lộ số điện thoại.</p></div>
            <div class="card feature"><span class="chip chip-red"><x-icon name="chart" /></span><h3>Báo cáo vận hành</h3><p>Sản lượng, doanh thu, tỷ lệ đúng hẹn, lý do phát lỗi theo ngày cho quản lý theo dõi.</p></div>
        </div>
    </div>
</section>
@endsection
