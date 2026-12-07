@extends('layouts.app', ['title' => 'Riwayat', 'back' => route('more')])

@section('content')
<form method="get" class="stack" style="gap:10px">
    <div class="chips">
        <a class="chip" aria-current="{{ $type ? 'false' : 'true' }}" href="{{ route('movements.index', array_filter(['bulan' => $month])) }}">Semua</a>
        @foreach ($types as $t)
            <a class="chip" aria-current="{{ $type === $t ? 'true' : 'false' }}" href="{{ route('movements.index', array_filter(['jenis' => $t->value, 'bulan' => $month])) }}">{{ $t->icon() }} {{ $t->label() }}</a>
        @endforeach
    </div>
    <div class="row">
        @if ($type) <input type="hidden" name="jenis" value="{{ $type->value }}"> @endif
        <input type="month" name="bulan" class="input grow" value="{{ $month }}" aria-label="Bulan" onchange="this.form.submit()">
        @if ($month) <a href="{{ route('movements.index', array_filter(['jenis' => $type?->value])) }}" class="btn sm">Semua bulan</a> @endif
    </div>
</form>

<div class="card">
    @php($lastDay = null)
    @forelse ($movements as $m)
        @php($day = $m->created_at->translatedFormat('l, j F Y'))
        @if ($day !== $lastDay)
            <div class="tiny bold muted" style="padding:12px 0 2px;text-transform:uppercase;letter-spacing:.04em">{{ $day }}</div>
            @php($lastDay = $day)
        @endif
        @include('partials.movement-row', ['showItem' => true])
    @empty
        <div class="empty"><div class="emo">🗒️</div><strong>Belum ada catatan</strong></div>
    @endforelse
</div>

@if ($movements->hasPages())
    <div class="btn-row">
        <a class="btn" href="{{ $movements->previousPageUrl() ?? '#' }}" @if($movements->onFirstPage()) style="opacity:.4;pointer-events:none" @endif>← Lebih baru</a>
        <a class="btn" href="{{ $movements->nextPageUrl() ?? '#' }}" @if(! $movements->hasMorePages()) style="opacity:.4;pointer-events:none" @endif>Lebih lama →</a>
    </div>
@endif
@endsection
