<ol class="timeline">
    @foreach ($events->reverse() as $event)
        <li @class(['tl-warn' => str_contains($event->description, 'sự cố') || str_contains($event->description, 'không thành công')])>
            <span class="tl-icon"><x-icon :name="str_contains($event->description, 'sự cố') ? 'alert' : $event->status->icon()" :size="13" /></span>
            <div class="tl-text">{{ $event->description }}</div>
            <div class="tl-meta">{{ $event->occurred_at->format('H:i · d/m/Y') }}@if (($showOffice ?? true) && $event->office) · {{ $event->office->name }}@endif</div>
        </li>
    @endforeach
</ol>
