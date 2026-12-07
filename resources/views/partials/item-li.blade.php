<a href="{{ route('items.show', $item) }}" class="li">
    @include('partials.media', ['item' => $item, 'class' => 'thumb'])
    <span class="grow">
        <span class="t ellipsis" style="display:block">{{ $item->name }}</span>
        <span class="s ellipsis" style="display:block">{{ $sub ?? collect([$item->code, $item->variantLabel(), $item->location->name])->filter()->implode(' · ') }}</span>
    </span>
    @isset($right)
        {!! $right !!}
    @else
        <span class="v"><b>{{ number_format($item->stock, 0, ',', '.') }}</b><small>{{ $item->unit }}</small></span>
    @endisset
</a>
