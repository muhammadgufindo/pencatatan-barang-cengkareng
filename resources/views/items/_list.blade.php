<div class="count-line"><span class="num">{{ $items->total() }}</span><span class="small muted">barang</span></div>
@if ($items->isEmpty())
    <div class="card empty">
        @include('partials.icon', ['name' => 'search', 'size' => 32])
        <strong>Tidak ketemu</strong>
        <label for="quick-cam" class="btn sm dark" style="cursor:pointer">@include('partials.icon', ['name' => 'camera', 'size' => 16]) Catat barang baru</label>
    </div>
@else
    <div class="tiles" style="margin-top:10px" data-feed>
        @include('items._tiles')
    </div>
@endif
