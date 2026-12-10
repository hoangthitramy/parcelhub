<div class="empty">
    <div class="chip chip-blue"><x-icon :name="$icon ?? 'box'" /></div>
    <strong>{{ $title }}</strong>
    @isset($text)<span>{{ $text }}</span>@endisset
</div>
