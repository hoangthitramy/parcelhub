{{-- $route: danh sách id bưu cục, $offices: keyBy id, $current: id bưu cục hiện tại (có thể null), $finished: đã kết thúc --}}
@php
    $route = array_map('intval', $route);
    $pos = isset($current) && $current ? array_search((int) $current, $route, true) : false;
    $finished = $finished ?? false;
@endphp
<div class="route-line">
    @foreach ($route as $i => $id)
        @php($o = $offices[$id] ?? null)
        <div @class([
            'stop',
            'hub' => $o?->isHub(),
            'done' => $finished || ($pos !== false && $i < $pos),
            'current' => ! $finished && $pos === $i,
        ])>
            <div class="dot">@if ($finished || ($pos !== false && $i < $pos))<x-icon name="check" :size="12" />@endif</div>
            <div class="name">{{ $o ? str_replace(['Trung tâm khai thác ', 'Bưu cục '], ['TT ', ''], $o->name) : '#'.$id }}</div>
            <div class="sub">{{ $o?->isHub() ? 'Trung tâm khai thác' : $o?->province }}</div>
        </div>
    @endforeach
</div>
