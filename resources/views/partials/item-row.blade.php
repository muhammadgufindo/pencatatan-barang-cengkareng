<a href="{{ route('items.show', $item) }}" class="item-row">
    @include('partials.thumb', ['item' => $item])
    <span class="grow">
        <span class="name ellipsis" style="display:block">{{ $item->name }}</span>
        <span class="meta ellipsis" style="display:block">
            @if ($item->variantLabel()) {{ $item->variantLabel() }} · @endif{{ $item->location->name }}
        </span>
        <span class="row wrap" style="gap:4px;margin-top:4px">
            @if ($item->isLow()) <span class="badge warn">Stok menipis</span> @endif
            @if ($item->condition->needsAttention()) <span class="badge {{ $item->condition->tone() }}">{{ $item->condition->label() }}</span> @endif
            @if ($item->isOnLoan()) <span class="badge {{ $item->isLoanOverdue() ? 'bad' : 'info' }}">{{ $item->isLoanOverdue() ? 'Telat kembali' : 'Dipinjam' }}</span> @endif
        </span>
    </span>
    <span class="qty"><b>{{ number_format($item->stock, 0, ',', '.') }}</b><small>{{ $item->unit }}</small></span>
</a>
