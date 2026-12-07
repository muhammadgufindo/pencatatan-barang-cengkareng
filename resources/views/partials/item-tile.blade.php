<a href="{{ route('items.show', $item) }}" class="tile">
    @include('partials.media', ['item' => $item, 'iconSize' => 46, 'iconStroke' => 1.25])
    <span>
        <span class="name ellipsis" style="display:block">{{ $item->name }}</span>
        @if ($item->variantLabel()) <span class="meta ellipsis" style="display:block;color:var(--ink-2)">{{ $item->variantLabel() }}</span> @endif
        <span class="meta ellipsis" style="display:block">{{ $item->location->name }}</span>
        <span class="code" style="display:block">{{ $item->code }}</span>
    </span>
    <span class="row between" style="padding:0 4px">
        <span class="num" style="font-size:26px">{{ number_format($item->stock, 0, ',', '.') }}</span>
        <span class="tiny muted">{{ $item->unit }}</span>
    </span>
</a>
