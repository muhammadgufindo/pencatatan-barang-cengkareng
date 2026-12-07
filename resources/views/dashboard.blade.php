@extends('layouts.app', ['title' => 'Beranda', 'bare' => true])

@section('content')
<div class="hero row between" style="padding-top:14px">
    <div>
        <p class="muted small bold">{{ now()->translatedFormat('l, j F Y') }}</p>
        <h1>{{ $greeting }}, {{ auth()->user()->firstName() }} 👋</h1>
    </div>
</div>

<label class="cta" for="quick-cam">
    <span class="ico">@include('partials.icon', ['name' => 'camera', 'size' => 28])</span>
    <span><strong>Jepret barang baru</strong><span>Foto → isi nama → simpan. Selesai.</span></span>
</label>

<div class="stats">
    <a class="stat" href="{{ route('items.index') }}"><span class="num">{{ $stats['items'] }}</span><span class="lbl">Jenis barang</span></a>
    <a class="stat warn" href="{{ route('shopping') }}"><span class="num">{{ $stats['low'] }}</span><span class="lbl">Stok menipis</span></a>
    <a class="stat bad" href="{{ route('items.index', ['f' => 'rusak']) }}"><span class="num">{{ $stats['repair'] }}</span><span class="lbl">Perlu perbaikan</span></a>
    <a class="stat info" href="{{ route('items.index', ['f' => 'dipinjam']) }}"><span class="num">{{ $stats['loans'] }}</span><span class="lbl">Sedang dipinjam</span></a>
</div>

@if ($low->isNotEmpty())
<section>
    <div class="section-title"><h2>🛒 Stok menipis</h2><a href="{{ route('shopping') }}">Daftar belanja</a></div>
    <div class="card flush list">
        @foreach ($low as $item) @include('partials.item-row') @endforeach
    </div>
</section>
@endif

@if ($loans->isNotEmpty())
<section>
    <div class="section-title"><h2>🤝 Sedang dipinjam</h2><a href="{{ route('items.index', ['f' => 'dipinjam']) }}">Semua</a></div>
    <div class="card flush list">
        @foreach ($loans as $item)
            <a href="{{ route('items.show', $item) }}" class="item-row">
                @include('partials.thumb')
                <span class="grow">
                    <span class="name ellipsis" style="display:block">{{ $item->fullName() }}</span>
                    <span class="meta ellipsis" style="display:block">{{ $item->loan_borrower }} · di {{ $item->location->name }}</span>
                </span>
                @if ($item->loan_due_at)
                    <span class="badge {{ $item->isLoanOverdue() ? 'bad' : 'info' }}">{{ $item->isLoanOverdue() ? 'Telat ' . (int) $item->loan_due_at->diffInDays(today()) . ' hari' : 'S/d ' . $item->loan_due_at->translatedFormat('j M') }}</span>
                @endif
            </a>
        @endforeach
    </div>
</section>
@endif

@if ($repair->isNotEmpty())
<section>
    <div class="section-title"><h2>🛠️ Perlu perbaikan</h2><a href="{{ route('items.index', ['f' => 'rusak']) }}">Semua</a></div>
    <div class="card flush list">
        @foreach ($repair as $item) @include('partials.item-row') @endforeach
    </div>
</section>
@endif

@if ($overdueRooms->isNotEmpty())
<section>
    <div class="section-title"><h2>📋 Waktunya cek ruangan</h2><a href="{{ route('locations.index') }}">Semua ruangan</a></div>
    <div class="card flush list">
        @foreach ($overdueRooms as $room)
            <a href="{{ route('opname.create', $room) }}" class="item-row">
                <span class="thumb">🚪</span>
                <span class="grow"><span class="name" style="display:block">{{ $room->name }}</span>
                    <span class="meta">{{ $room->last_checked_at ? 'Terakhir dicek '.$room->last_checked_at->diffForHumans() : 'Belum pernah dicek' }}</span></span>
                <span class="btn sm soft">Cek</span>
            </a>
        @endforeach
    </div>
</section>
@endif

<section>
    <div class="section-title"><h2>Aktivitas terbaru</h2><a href="{{ route('movements.index') }}">Riwayat</a></div>
    <div class="card">
        @forelse ($recent as $m)
            @include('partials.movement-row', ['showItem' => true])
        @empty
            <div class="empty"><div class="emo">📷</div><strong>Belum ada catatan</strong>Mulai dengan menekan tombol Jepret.</div>
        @endforelse
    </div>
</section>
@endsection
