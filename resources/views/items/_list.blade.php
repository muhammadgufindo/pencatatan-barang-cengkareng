<div class="count-line"><span class="num">{{ $items->total() }}</span><span class="small muted">barang</span></div>
@if ($items->isEmpty())
    <div class="card empty">
        @include('partials.icon', ['name' => 'search', 'size' => 32])
        <strong>Tidak ketemu</strong>
    </div>
@else
    <div class="tiles" style="margin-top:10px">
        @foreach ($items as $item) @include('partials.item-tile') @endforeach
    </div>
    @if ($items->hasPages())
        <div class="btn-row" style="margin-top:12px">
            <a class="btn" href="{{ $items->previousPageUrl() ?? '#' }}" @if($items->onFirstPage()) style="opacity:.35;pointer-events:none" @endif>@include('partials.icon', ['name' => 'back', 'size' => 18]) Sebelumnya</a>
            <a class="btn dark" href="{{ $items->nextPageUrl() ?? '#' }}" @if(! $items->hasMorePages()) style="opacity:.35;pointer-events:none" @endif>Berikutnya</a>
        </div>
    @endif
@endif
