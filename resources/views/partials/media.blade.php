{{-- Foto barang, atau tile pastel + ikon kategori bila belum ada foto. --}}
<span class="media {{ $class ?? '' }}" @unless($item->photo_path) style="background: {{ \App\Support\Icon::tint($item->category_id ?? 0) }}" @endunless>
    @if ($item->photo_path)
        <img src="{{ route('photo', $item->photo_path) }}" alt="" loading="lazy">
    @else
        @include('partials.icon', ['name' => $item->category?->icon ?? 'box', 'size' => $iconSize ?? 24, 'stroke' => $iconStroke ?? 1.5])
    @endif
    @if (($pill ?? false) && ($status = $item->status()))
        <span class="pill on-media {{ $status[1] }}">{{ $status[0] }}</span>
    @endif
</span>
