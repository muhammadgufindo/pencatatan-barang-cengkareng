@extends('layouts.app', ['title' => 'Beranda', 'bare' => true])

@section('content')
<div class="hello">
    <span class="avatar">@include('partials.icon', ['name' => 'user', 'size' => 20])</span>
    <div class="grow" style="min-width:0">
        <div class="small muted ellipsis">{{ now()->translatedFormat('l, j F') }}</div>
        <h1 class="ellipsis">Halo, {{ auth()->user()->firstName() }}</h1>
    </div>
    <a href="{{ route('notifications.index') }}" class="circle-btn bell" aria-label="Notifikasi{{ $unread ? ', '.$unread.' belum dibaca' : '' }}">
        @include('partials.icon', ['name' => 'bell', 'size' => 20])
        <span class="badge" data-unread @unless($unread) hidden @endunless>{{ $unread > 9 ? '9+' : $unread }}</span>
    </a>
    <label for="quick-cam" class="circle-btn dark" style="cursor:pointer" aria-label="Barang baru" title="Barang baru">@include('partials.icon', ['name' => 'camera', 'size' => 20])</label>
</div>

<div class="stats">
    <a class="stat hero" href="{{ route('items.index') }}">
        <span class="stack" style="gap:14px">
            <span class="lbl"><i></i>Semua barang</span>
            <span class="num" style="font-size:56px">{{ $stats['items'] }}</span>
            @if ($stats['value'] > 0) <span class="small" style="color:rgb(255 255 255 / 70%)">Nilai stok {{ rupiah($stats['value']) }}</span> @endif
        </span>
        <span class="circle-btn" style="background:#fff;color:#111">@include('partials.icon', ['name' => 'chev', 'size' => 20])</span>
    </a>
    <div class="stat today">
        <div class="row between">
            <span class="lbl"><i></i>Hari ini</span>
            <a href="{{ route('movements.index') }}" class="small muted">{{ $today['moves'] }} mutasi</a>
        </div>
        <div class="today-nums">
            <div><span class="num">{{ $today['in'] }}</span><span class="tiny muted">unit masuk</span></div>
            <div><span class="num">{{ $today['out'] }}</span><span class="tiny muted">unit keluar</span></div>
            <div><span class="num" style="font-size:clamp(15px, 4.4vw, 22px);line-height:1.9;letter-spacing:-.02em">{{ $today['spent'] > 0 ? rupiah($today['spent']) : '—' }}</span><span class="tiny muted">belanja bulan ini</span></div>
        </div>
        @php
            $weekMax = max(1, $week->max(fn ($d) => max($d['in'], $d['out'])));
        @endphp
        <div class="week" role="img" aria-label="Barang masuk dan keluar 7 hari terakhir">
            @foreach ($week as $d)
                <div class="col" title="{{ $d['label'] }}: masuk {{ $d['in'] }}, keluar {{ $d['out'] }}">
                    <div class="pair"><i style="height:{{ round($d['in'] / $weekMax * 100) }}%"></i><i class="out" style="height:{{ round($d['out'] / $weekMax * 100) }}%"></i></div>
                    <span>{{ $d['label'] }}</span>
                </div>
            @endforeach
        </div>
        <div class="legend"><span><i></i>Masuk</span><span><i class="out"></i>Keluar</span><span class="muted">7 hari terakhir</span></div>
    </div>
    <a class="stat" href="#dipinjam"><span class="lbl"><i style="background:var(--accent)"></i>Sedang dipinjam</span><span class="num">{{ $stats['loans'] }}</span><span class="stat-go">Lihat →</span></a>
    <a class="stat" href="#perbaikan"><span class="lbl"><i style="background:var(--bad)"></i>Perlu perbaikan</span><span class="num">{{ $stats['repair'] }}</span><span class="stat-go">Lihat →</span></a>
    <a class="stat" href="#menipis"><span class="lbl"><i style="background:var(--warn)"></i>Stok menipis</span><span class="num">{{ $stats['low'] }}</span><span class="stat-go">Lihat →</span></a>
    <a class="stat" href="#kedaluwarsa"><span class="lbl"><i style="background:#b54708"></i>Kedaluwarsa ≤30 hr</span><span class="num">{{ $stats['expiring'] }}</span><span class="stat-go">Lihat →</span></a>
</div>

@if ($loans->isNotEmpty())
<section id="dipinjam">
    <div class="sec"><h2>Sedang dipinjam</h2><span>{{ $loans->count() }}</span></div>
    <div class="card flush list">
        @foreach ($loans as $item)
            @include('partials.item-li', [
                'sub' => $item->loan_borrower.' · di '.$item->location->name.($item->loan_due_at ? ' · kembali '.$item->loan_due_at->translatedFormat('j M') : ''),
                'right' => $item->isLoanOverdue()
                    ? '<span class="pill bad">Telat '.(int) $item->loan_due_at->diffInDays(today()).' hari</span>'
                    : '<span class="pill info">Dipinjam</span>',
            ])
        @endforeach
    </div>
</section>
@endif

@if ($repair->isNotEmpty())
<section id="perbaikan">
    <div class="sec"><h2>Perlu perbaikan</h2><span>{{ $repair->count() }}</span></div>
    <div class="card flush list">
        @foreach ($repair as $item)
            @include('partials.item-li', [
                'sub' => collect([$item->condition_note, $item->location->name])->filter()->implode(' · '),
                'right' => '<span class="pill '.$item->condition->tone().'">'.$item->condition->label().'</span>',
            ])
        @endforeach
    </div>
</section>
@endif

@if ($low->isNotEmpty())
<section id="menipis">
    <div class="sec"><h2>Stok menipis</h2><a href="{{ route('shopping') }}">Daftar belanja</a></div>
    <div class="card flush list">
        @foreach ($low as $item)
            @php
                $days = $item->daysLeft();
            @endphp
            @include('partials.item-li', [
                'sub' => 'Batas min '.$item->min_stock.' · '.($days === null ? 'belum ada pemakaian' : ($days === 0 ? 'habis hari ini' : 'habis ±'.$days.' hari')),
            ])
        @endforeach
    </div>
</section>
@endif

@if ($expiring->isNotEmpty())
<section id="kedaluwarsa">
    <div class="sec"><h2>Kedaluwarsa</h2><span>{{ $expiring->count() }}</span></div>
    <div class="card flush list">
        @foreach ($expiring as $item)
            @include('partials.item-li', [
                'sub' => 'Sisa '.$item->stock.' '.$item->unit.' · '.$item->location->name,
                'right' => '<span class="pill '.($item->isExpired() ? 'bad' : 'warn').'">'.($item->isExpired() ? 'Lewat '.$item->expires_at->translatedFormat('j M') : $item->expires_at->translatedFormat('j M y')).'</span>',
            ])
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

@if ($topWeek->isNotEmpty())
<section>
    <div class="sec"><h2>Paling banyak dipakai minggu ini</h2><a href="{{ route('reports.index') }}">Laporan</a></div>
    <div class="card flush list">
        @foreach ($topWeek as $i => $row)
            @if ($row->item)
                @include('partials.item-li', [
                    'item' => $row->item->loadMissing('location'),
                    'sub' => 'Peringkat '.($i + 1).' · sisa '.$row->item->stock.' '.$row->item->unit,
                    'right' => '<span class="v"><b>'.$row->total.'</b><small>keluar</small></span>',
                ])
            @endif
        @endforeach
    </div>
</section>
@endif

<section>
    <div class="sec"><h2>Mutasi terbaru</h2><a href="{{ route('movements.index') }}">Semua</a></div>
    <div class="card" style="padding:6px 16px">
        <div class="feed">
            @forelse ($recent as $m)
                @include('partials.movement-row', ['showItem' => true])
            @empty
                <div class="empty">@include('partials.icon', ['name' => 'camera', 'size' => 32])<strong>Belum ada catatan</strong><label for="quick-cam" class="btn sm dark" style="cursor:pointer">Catat barang pertama</label></div>
            @endforelse
        </div>
    </div>
</section>
@endsection
