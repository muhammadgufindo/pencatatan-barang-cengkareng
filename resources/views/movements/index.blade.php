@extends('layouts.app', ['title' => 'Riwayat', 'back' => route('more')])

@section('content')
<form method="get" class="stack" style="gap:10px">
    <div class="chips">
        <a class="chip" aria-current="{{ $type ? 'false' : 'true' }}" href="{{ route('movements.index', array_filter(['bulan' => $month])) }}">Semua</a>
        @foreach ($types as $t)
            <a class="chip" aria-current="{{ $type === $t ? 'true' : 'false' }}" href="{{ route('movements.index', array_filter(['jenis' => $t->value, 'bulan' => $month])) }}">@include('partials.icon', ['name' => $t->icon(), 'size' => 16]) {{ $t->label() }}</a>
        @endforeach
    </div>
    @if ($type) <input type="hidden" name="jenis" value="{{ $type->value }}"> @endif
    <input type="month" name="bulan" class="input" value="{{ $month }}" aria-label="Bulan" onchange="this.form.submit()">
</form>

<div class="card" style="padding:2px 16px 8px">
    @php
        $lastDay = null;
    @endphp
    @forelse ($movements as $m)
        @php
            $day = $m->created_at->translatedFormat('l, j F');
        @endphp
        @if ($day !== $lastDay)
            <div class="day">{{ $day }}</div>
            @php
                $lastDay = $day;
            @endphp
        @endif
        @include('partials.movement-row', ['showItem' => true])
    @empty
        <div class="empty">@include('partials.icon', ['name' => 'history', 'size' => 32])<strong>Kosong</strong></div>
    @endforelse
</div>

@if ($movements->hasPages())
    <div class="btn-row">
        <a class="btn" href="{{ $movements->previousPageUrl() ?? '#' }}" @if($movements->onFirstPage()) style="opacity:.35;pointer-events:none" @endif>Lebih baru</a>
        <a class="btn dark" href="{{ $movements->nextPageUrl() ?? '#' }}" @if(! $movements->hasMorePages()) style="opacity:.35;pointer-events:none" @endif>Lebih lama</a>
    </div>
@endif
@endsection
