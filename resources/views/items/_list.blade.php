<p class="small muted bold" style="margin:0 2px 8px">{{ $items->total() }} barang</p>
@if ($items->isEmpty())
    <div class="card empty">
        <div class="emo">🔍</div>
        <strong>Tidak ada yang cocok</strong>
        Coba kata lain, atau <label for="quick-cam" style="color:var(--primary);font-weight:700;cursor:pointer">jepret barang baru</label>.
    </div>
@else
    <div class="card flush list">
        @foreach ($items as $item) @include('partials.item-row') @endforeach
    </div>
    @if ($items->hasPages())
        <div class="btn-row" style="margin-top:12px">
            <a class="btn {{ $items->onFirstPage() ? 'disabled' : '' }}" href="{{ $items->previousPageUrl() ?? '#' }}" @if($items->onFirstPage()) aria-disabled="true" style="opacity:.4;pointer-events:none" @endif>← Sebelumnya</a>
            <a class="btn" href="{{ $items->nextPageUrl() ?? '#' }}" @if(! $items->hasMorePages()) aria-disabled="true" style="opacity:.4;pointer-events:none" @endif>Berikutnya →</a>
        </div>
    @endif
@endif
