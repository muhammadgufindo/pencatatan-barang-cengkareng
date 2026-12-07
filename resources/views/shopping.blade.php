@extends('layouts.app', ['title' => 'Daftar belanja', 'back' => route('more')])

@section('content')
@if ($items->isEmpty())
    <div class="card empty"><div class="emo">🎉</div><strong>Stok aman semua</strong>Belum ada barang habis pakai yang di bawah batas minimum.</div>
@else
    <div class="notice warn"><span class="emo">🛒</span><span>Dibuat otomatis dari barang yang stoknya di bawah batas. Jumlah saran = isi ulang sampai 2× batas minimum.</span></div>

    <div class="card flush list">
        @foreach ($items as $item)
            <a href="{{ route('items.show', $item) }}" class="item-row">
                @include('partials.thumb')
                <span class="grow">
                    <span class="name ellipsis" style="display:block">{{ $item->fullName() }}</span>
                    <span class="meta">Sisa {{ $item->stock }} · batas {{ $item->min_stock }} · {{ $item->location->name }}</span>
                </span>
                <span class="qty"><b>+{{ $item->restockSuggestion() }}</b><small>{{ $item->unit }}</small></span>
            </a>
        @endforeach
    </div>

    <textarea id="share-text" hidden readonly>{{ $shareText }}</textarea>
    <div class="stack">
        <a class="btn primary block" href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener">💬 Kirim ke WhatsApp</a>
        <div class="btn-row">
            <button class="btn soft" data-copy="share-text">📋 Salin teks</button>
            <button class="btn soft" onclick="window.print()">🖨️ Cetak</button>
        </div>
    </div>
    <p class="small muted center">Setelah barang dibeli, buka barangnya lalu tekan <b>+ Masuk</b>.</p>
@endif
@endsection
