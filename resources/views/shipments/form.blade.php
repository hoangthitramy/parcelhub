@extends('layouts.app')
@section('title', $shipment ? 'Sửa '.$shipment->code : 'Tạo bưu gửi')

@php
    $v = fn (string $key, $fallback = null) => old($key, $shipment?->{$key} instanceof \BackedEnum ? $shipment->{$key}->value : ($shipment?->{$key} ?? ($defaults[$key] ?? $fallback)));
    $lockOrigin = auth()->user()->role === \App\Enums\Role::Receptionist || ($shipment && $shipment->status === \App\Enums\ShipmentStatus::AtOffice);
    $byProvince = $offices->groupBy('province');
@endphp

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">{{ $shipment ? 'Sửa bưu gửi' : (auth()->user()->role === \App\Enums\Role::Receptionist ? 'Nhận gửi tại quầy' : 'Đơn hàng mới') }}</div>
        <h1>{{ $shipment ? $shipment->code : 'Tạo bưu gửi' }}</h1>
        <p>Cước và ngày giao dự kiến cập nhật ngay khi bạn nhập, con số cuối cùng được chốt lúc lưu.</p>
    </div>
</div>

<form method="post" action="{{ $shipment ? route('shipments.update', $shipment) : route('shipments.store') }}" id="shipment-form">
    @csrf
    @if ($shipment) @method('put') @endif
    <div class="split">
        <div class="card">
            <div class="card-body">
                <div class="form-section">
                    <div class="section-title"><span class="chip chip-sm chip-blue"><x-icon name="home" :size="16" /></span><div><h3>Người gửi</h3><p>Bưu tá sẽ tới địa chỉ này để lấy hàng.</p></div></div>
                    <div class="form-grid">
                        <div class="field"><label for="sender_name">Họ tên</label><input id="sender_name" name="sender_name" value="{{ $v('sender_name') }}" required>@error('sender_name')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field"><label for="sender_phone">Số điện thoại</label><input id="sender_phone" name="sender_phone" value="{{ $v('sender_phone') }}" inputmode="tel" required>@error('sender_phone')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field full"><label for="sender_address">Địa chỉ lấy hàng</label><input id="sender_address" name="sender_address" value="{{ $v('sender_address') }}" placeholder="Số nhà, đường, phường/xã, quận/huyện" required>@error('sender_address')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field full">
                            <label for="origin_office_id">Bưu cục gửi</label>
                            @if ($lockOrigin)
                                <input type="hidden" name="origin_office_id" value="{{ $v('origin_office_id') }}">
                                <input value="{{ $offices->firstWhere('id', $v('origin_office_id'))?->name }}" disabled>
                            @else
                                <select id="origin_office_id" name="origin_office_id" required>
                                    @foreach ($byProvince as $province => $group)
                                        <optgroup label="{{ $province }}">
                                            @foreach ($group as $o)<option value="{{ $o->id }}" @selected($v('origin_office_id') == $o->id)>{{ $o->name }}</option>@endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                <span class="hint">Bưu cục phụ trách khu vực lấy hàng.</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="section-title"><span class="chip chip-sm chip-green"><x-icon name="map-pin" :size="16" /></span><div><h3>Người nhận</h3><p>Tên người nhận được che một phần trên trang tra cứu công khai.</p></div></div>
                    <div class="form-grid">
                        <div class="field"><label for="receiver_name">Họ tên</label><input id="receiver_name" name="receiver_name" value="{{ $v('receiver_name') }}" required>@error('receiver_name')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field"><label for="receiver_phone">Số điện thoại</label><input id="receiver_phone" name="receiver_phone" value="{{ $v('receiver_phone') }}" inputmode="tel" required>@error('receiver_phone')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field full"><label for="receiver_address">Địa chỉ giao hàng</label><input id="receiver_address" name="receiver_address" value="{{ $v('receiver_address') }}" required>@error('receiver_address')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field full">
                            <label for="destination_office_id">Bưu cục phát</label>
                            <select id="destination_office_id" name="destination_office_id" required>
                                @foreach ($byProvince as $province => $group)
                                    <optgroup label="{{ $province }}">
                                        @foreach ($group as $o)<option value="{{ $o->id }}" @selected($v('destination_office_id') == $o->id)>{{ $o->name }}</option>@endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="section-title"><span class="chip chip-sm chip-orange"><x-icon name="box" :size="16" /></span><div><h3>Hàng hóa</h3><p>Hàng cồng kềnh tính theo khối lượng quy đổi D × R × C / 6000.</p></div></div>
                    <div class="form-grid">
                        <div class="field"><label for="content">Nội dung hàng</label><input id="content" name="content" value="{{ $v('content') }}" placeholder="Ví dụ: Quần áo, sách"></div>
                        <div class="field"><label for="weight_grams">Khối lượng (gram)</label><input id="weight_grams" name="weight_grams" type="number" min="1" value="{{ $v('weight_grams') }}" required>@error('weight_grams')<span class="error">{{ $message }}</span>@enderror</div>
                        <div class="field full">
                            <label>Kích thước D × R × C (cm)</label>
                            <div class="dims">
                                <input name="length_cm" type="number" min="0" value="{{ $v('length_cm') }}" placeholder="Dài" aria-label="Dài">
                                <input name="width_cm" type="number" min="0" value="{{ $v('width_cm') }}" placeholder="Rộng" aria-label="Rộng">
                                <input name="height_cm" type="number" min="0" value="{{ $v('height_cm') }}" placeholder="Cao" aria-label="Cao">
                            </div>
                        </div>
                        <div class="field"><label for="cod_amount">Tiền thu hộ (đ)</label><input id="cod_amount" name="cod_amount" type="number" min="0" step="1000" value="{{ $v('cod_amount', 0) }}"><span class="hint">Phí 1%, tối thiểu 10.000 đ.</span></div>
                        <div class="field"><label for="declared_value">Giá trị khai báo (đ)</label><input id="declared_value" name="declared_value" type="number" min="0" step="1000" value="{{ $v('declared_value', 0) }}"><span class="hint">Từ 1.000.000 đ tính bảo hiểm 0,5%.</span></div>
                        <div class="field full"><label for="note">Ghi chú cho bưu tá</label><textarea id="note" name="note" rows="2" placeholder="Ví dụ: gọi trước khi giao, giao giờ hành chính">{{ $v('note') }}</textarea></div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="section-title"><span class="chip chip-sm chip-violet"><x-icon name="zap" :size="16" /></span><div><h3>Dịch vụ</h3></div></div>
                    <div class="choice">
                        @foreach ($services as $s)
                            <label>
                                <input type="radio" name="service" value="{{ $s->value }}" @checked($v('service', 'standard') === $s->value)>
                                <span>{{ $s->label() }}<small>{{ $s->value === 'express' ? 'Ưu tiên khai thác và phát, giá × 1,5' : 'Giá tốt cho hàng không gấp' }}</small></span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <aside class="card sticky" id="quote-panel" data-endpoint="{{ url('/api/quote') }}">
            <div class="card-head"><div class="title"><x-icon name="calculator" /><h2>Tạm tính</h2></div><span class="small faint" data-q="state"></span></div>
            <div class="card-body stack">
                <div>
                    <div class="stat-label">Tổng cước</div>
                    <div class="result-total" data-q="total">—</div>
                    <div class="small muted" data-q="zone"></div>
                </div>
                <table class="fee-table">
                    <tr><td class="muted">Cước vận chuyển</td><td class="right" data-q="shipping">—</td></tr>
                    <tr><td class="muted">Phí thu hộ</td><td class="right" data-q="cod">—</td></tr>
                    <tr><td class="muted">Phí bảo hiểm</td><td class="right" data-q="insurance">—</td></tr>
                </table>
                <div class="row" style="padding:12px;border-radius:10px;background:var(--green-50);color:#065f46">
                    <x-icon name="clock" />
                    <div><strong data-q="eta">—</strong><div class="small" data-q="hours"></div></div>
                </div>
                <div>
                    <div class="stat-label" style="margin-bottom:10px">Tuyến dự kiến</div>
                    <div class="route-compact" data-q="route"></div>
                </div>
            </div>
            <div class="card-foot row" style="justify-content:flex-end">
                <a class="btn" href="{{ $shipment ? route('shipments.show', $shipment) : route('shipments.index') }}">Hủy bỏ</a>
                <button class="btn btn-primary">{{ $shipment ? 'Lưu thay đổi' : 'Tạo bưu gửi' }}</button>
            </div>
        </aside>
    </div>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('shipment-form');
    const panel = document.getElementById('quote-panel');
    const q = (name) => panel.querySelector(`[data-q="${name}"]`);
    const vnd = (n) => new Intl.NumberFormat('vi-VN').format(n) + ' đ';
    const zones = { intra_province: 'Nội tỉnh', intra_region: 'Nội miền', inter_region: 'Liên miền' };
    let timer, seq = 0;

    async function refresh() {
        const data = Object.fromEntries(new FormData(form));
        if (!data.weight_grams || !data.origin_office_id || !data.destination_office_id) return;
        const id = ++seq;
        panel.classList.add('loading');
        q('state').textContent = 'Đang tính…';
        try {
            const res = await fetch(panel.dataset.endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify(data),
            });
            const body = await res.json();
            if (id !== seq) return;
            if (!res.ok) {
                q('state').textContent = body.message ?? 'Chưa tính được';
                return;
            }
            const d = body.data;
            q('total').textContent = vnd(d.fee.total);
            q('zone').textContent = `${zones[d.zone] ?? d.zone} · tính theo ${new Intl.NumberFormat('vi-VN').format(d.chargeable_weight_grams)} g`;
            q('shipping').textContent = vnd(d.fee.shipping);
            q('cod').textContent = vnd(d.fee.cod);
            q('insurance').textContent = vnd(d.fee.insurance);
            const eta = new Date(d.predicted_delivery_at);
            const pad = (n) => String(n).padStart(2, '0');
            q('eta').textContent = `Giao dự kiến ${pad(eta.getHours())}:${pad(eta.getMinutes())}, ${pad(eta.getDate())}/${pad(eta.getMonth() + 1)}`;
            q('hours').textContent = `qua ${d.route.length} điểm, khoảng ${Math.round(d.transit_hours)} giờ chạy xe`;
            q('route').replaceChildren(...d.route.map((o) => {
                const leg = document.createElement('div');
                leg.className = 'leg' + (o.code.startsWith('HUB') ? ' hub' : '');
                leg.innerHTML = '<span class="pin"></span><div><strong></strong></div>';
                leg.querySelector('strong').textContent = o.name;
                return leg;
            }));
            q('state').textContent = 'Cập nhật lúc ' + new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
        } catch {
            q('state').textContent = 'Mất kết nối';
        } finally {
            if (id === seq) panel.classList.remove('loading');
        }
    }

    form.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(refresh, 350); });
    form.addEventListener('change', refresh);
    refresh();
})();
</script>
@endpush
