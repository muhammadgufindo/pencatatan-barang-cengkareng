@extends('layouts.app', ['title' => 'Daftar belanja', 'back' => route('more')])

@section('content')
@if ($items->isEmpty())
    <div class="card empty">@include('partials.icon', ['name' => 'check', 'size' => 32])<strong>Stok aman</strong><span class="small">Tidak ada yang menipis atau akan habis minggu ini.</span></div>
@else
    <div class="stats">
        <div class="stat"><span class="lbl"><i style="background:var(--warn)"></i>Perlu dibeli</span><span class="num">{{ $items->count() }}</span></div>
        <div class="stat"><span class="lbl"><i></i>Perkiraan biaya</span><span class="num" style="font-size:26px;line-height:1.2">{{ $estimate > 0 ? rupiah($estimate) : '—' }}</span></div>
    </div>
    <p class="small muted" style="margin:0 2px">Diurutkan dari yang paling cepat habis. Jumlah saran = cukup untuk 14 hari pemakaian.</p>

    <div class="card flush list">
        @foreach ($items as $item)
            @php
                $days = $item->daysLeft();
            @endphp
            @include('partials.item-li', [
                'sub' => 'Sisa '.$item->stock.' · '.($days === null ? 'belum ada pemakaian' : ($days === 0 ? 'habis hari ini' : 'habis ±'.$days.' hari')),
                'right' => '<span class="v"><small>beli</small><b>'.$item->restockSuggestion().'</b><small>'.e($item->unit).'</small></span>',
            ])
            <a href="{{ route('movements.create', ['jenis' => 'masuk', 'barang' => $item->code, 'qty' => $item->restockSuggestion()]) }}" class="buy-done">@include('partials.icon', ['name' => 'in', 'size' => 16]) Sudah dibeli? Catat masuk</a>
        @endforeach
    </div>

    <textarea id="share-text" hidden readonly>{{ $shareText }}</textarea>
    <a class="btn dark block" href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'chat', 'size' => 18]) Kirim ke WhatsApp</a>
    <div class="btn-row">
        <button class="btn" data-copy="share-text">@include('partials.icon', ['name' => 'copy', 'size' => 18]) Salin</button>
        <button class="btn" onclick="window.print()">@include('partials.icon', ['name' => 'printer', 'size' => 18]) Cetak</button>
    </div>
@endif
@endsection
