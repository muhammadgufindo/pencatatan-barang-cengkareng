@extends('layouts.app', ['title' => 'Beranda', 'bare' => true])

@section('content')
<div class="hello">
    <span class="avatar">@include('partials.icon', ['name' => 'user', 'size' => 20])</span>
    <div class="grow">
        <div class="small muted">{{ now()->translatedFormat('l, j F') }}</div>
        <h1>Halo, {{ auth()->user()->firstName() }}</h1>
    </div>
    <a href="{{ route('items.index') }}" class="circle-btn" aria-label="Cari barang">@include('partials.icon', ['name' => 'search', 'size' => 20])</a>
</div>

<div class="stats">
    <a class="stat hero" href="{{ route('items.index') }}">
        <span class="stack" style="gap:14px">
            <span class="lbl"><i></i>Semua barang</span>
            <span class="num" style="font-size:56px">{{ $stats['items'] }}</span>
        </span>
        <span class="circle-btn" style="background:#fff;color:#111">@include('partials.icon', ['name' => 'chev', 'size' => 20])</span>
    </a>
    <a class="stat" href="{{ route('shopping') }}"><span class="lbl"><i style="background:var(--warn)"></i>Menipis</span><span class="num">{{ $stats['low'] }}</span></a>
    <a class="stat" href="{{ route('items.index', ['f' => 'dipinjam']) }}"><span class="lbl"><i style="background:var(--accent)"></i>Dipinjam</span><span class="num">{{ $stats['loans'] }}</span></a>
    <a class="stat" href="{{ route('items.index', ['f' => 'rusak']) }}"><span class="lbl"><i style="background:var(--bad)"></i>Rusak</span><span class="num">{{ $stats['repair'] }}</span></a>
    <a class="stat" href="{{ route('movements.index', ['jenis' => 'keluar']) }}"><span class="lbl"><i></i>Keluar hari ini</span><span class="num">{{ $stats['out_today'] }}</span></a>
</div>

@if ($loans->isNotEmpty())
<section>
    <div class="sec"><h2>Sedang dipinjam</h2><a href="{{ route('items.index', ['f' => 'dipinjam']) }}">Semua</a></div>
    <div class="card flush list">
        @foreach ($loans as $item)
            @include('partials.item-li', [
                'sub' => $item->loan_borrower.' · '.$item->location->name,
                'right' => $item->loan_due_at ? '<span class="pill '.($item->isLoanOverdue() ? 'bad' : 'info').'">'.($item->isLoanOverdue() ? 'Telat '.(int) $item->loan_due_at->diffInDays(today()).' hr' : 's/d '.$item->loan_due_at->translatedFormat('j M')).'</span>' : null,
            ])
        @endforeach
    </div>
</section>
@endif

@if ($low->isNotEmpty())
<section>
    <div class="sec"><h2>Stok menipis</h2><a href="{{ route('shopping') }}">Daftar belanja</a></div>
    <div class="card flush list">
        @foreach ($low as $item) @include('partials.item-li') @endforeach
    </div>
</section>
@endif

@if ($repair->isNotEmpty())
<section>
    <div class="sec"><h2>Perlu perbaikan</h2><a href="{{ route('items.index', ['f' => 'rusak']) }}">Semua</a></div>
    <div class="card flush list">
        @foreach ($repair as $item)
            @include('partials.item-li', ['right' => '<span class="pill '.$item->condition->tone().'">'.$item->condition->label().'</span>'])
        @endforeach
    </div>
</section>
@endif

@if ($overdueRooms->isNotEmpty())
<section>
    <div class="sec"><h2>Belum dicek</h2><a href="{{ route('locations.index') }}">Ruangan</a></div>
    <div class="card flush list">
        @foreach ($overdueRooms as $room)
            <a href="{{ route('opname.create', $room) }}" class="li">
                <span class="media thumb">@include('partials.icon', ['name' => 'door'])</span>
                <span class="grow"><span class="t" style="display:block">{{ $room->name }}</span>
                    <span class="s">{{ $room->last_checked_at ? $room->last_checked_at->diffForHumans() : 'Belum pernah' }}</span></span>
                <span class="btn sm soft">Cek</span>
            </a>
        @endforeach
    </div>
</section>
@endif

<section>
    <div class="sec"><h2>Terbaru</h2><a href="{{ route('movements.index') }}">Riwayat</a></div>
    <div class="card" style="padding:6px 16px">
        <div class="feed">
            @forelse ($recent as $m)
                @include('partials.movement-row', ['showItem' => true])
            @empty
                <div class="empty">@include('partials.icon', ['name' => 'camera', 'size' => 32])<strong>Belum ada catatan</strong></div>
            @endforelse
        </div>
    </div>
</section>
@endsection
