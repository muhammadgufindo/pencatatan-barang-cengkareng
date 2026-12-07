<span class="thumb">
    @if ($item->photo_path)
        <img src="{{ route('photo', $item->photo_path) }}" alt="" loading="lazy">
    @else
        {{ $item->category?->icon ?? '📦' }}
    @endif
</span>
