@foreach ($items as $item) @include('partials.item-tile') @endforeach
@if ($items->hasMorePages())
    <a href="{{ $items->nextPageUrl() }}" class="btn block load-more" data-next="{{ $items->nextPageUrl() }}">Muat lagi</a>
@endif
