@extends('layouts.app', ['title' => 'Mutasi'])

@section('actions')
    <a href="{{ route('reports.movements', array_filter(['bulan' => $month])) }}" class="circle-btn" aria-label="Unduh CSV">@include('partials.icon', ['name' => 'download', 'size' => 18])</a>
@endsection

@section('content')
<div class="card actions">
    @foreach ([
        ['masuk', 'in', 'Masuk'], ['keluar', 'out', 'Keluar'], ['pindah', 'truck', 'Pindah'], ['pinjam', 'loan', 'Pinjam'],
        ['kembali', 'return', 'Kembali'], ['kondisi', 'wrench', 'Kondisi'], ['koreksi', 'edit', 'Koreksi'],
    ] as [$jenis, $icon, $label])
        <a href="{{ route('movements.create', ['jenis' => $jenis]) }}"><span class="ic {{ $jenis === 'keluar' ? 'dark' : '' }}">@include('partials.icon', ['name' => $icon])</span>{{ $label }}</a>
    @endforeach
    <a href="{{ route('locations.index') }}"><span class="ic">@include('partials.icon', ['name' => 'check-list'])</span>Cek ruangan</a>
</div>

@if ($itemFilter)
    <div class="banner info">@include('partials.icon', ['name' => 'box', 'size' => 20])<span class="grow">{{ $itemFilter->fullName() }} · {{ $itemFilter->code }}</span><a href="{{ route('movements.index') }}" class="btn sm">Semua barang</a></div>
@endif

<form method="get" class="stack" style="gap:10px">
    @if ($itemFilter) <input type="hidden" name="barang" value="{{ $itemFilter->code }}"> @endif
    <div class="chips">
        <a class="chip" aria-current="{{ $type ? 'false' : 'true' }}" href="{{ route('movements.index', array_filter(['bulan' => $month, 'barang' => $itemFilter?->code])) }}">Semua</a>
        @foreach ($types as $t)
            <a class="chip" aria-current="{{ $type === $t ? 'true' : 'false' }}" href="{{ route('movements.index', array_filter(['jenis' => $t->value, 'bulan' => $month, 'barang' => $itemFilter?->code])) }}">{{ $t->label() }}</a>
        @endforeach
    </div>
    @if ($type) <input type="hidden" name="jenis" value="{{ $type->value }}"> @endif
    <input type="month" name="bulan" class="input" value="{{ $month }}" aria-label="Bulan" onchange="this.form.submit()">
</form>

<div class="card" style="padding:2px 16px 8px">
    @if ($movements->isEmpty())
        <div class="empty">@include('partials.icon', ['name' => 'history', 'size' => 32])<strong>Belum ada mutasi</strong></div>
    @else
        <div class="feed">
            @include('movements._rows')
        </div>
    @endif
</div>
@endsection
