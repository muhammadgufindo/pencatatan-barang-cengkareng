@extends('layouts.app', ['title' => $location->name, 'back' => route('locations.index')])

@section('actions')
    <a href="{{ route('labels.sheet', ['ruangan' => $location->id]) }}" class="circle-btn" aria-label="Cetak label">@include('partials.icon', ['name' => 'printer', 'size' => 18])</a>
@endsection

@section('content')
<div class="card">
    <div class="row between">
        <div>
            <div class="small muted">{{ $location->area ?? 'Ruangan' }}</div>
            <div style="margin-top:8px"><span class="num" style="font-size:52px">{{ $items->count() }}</span><span class="muted"> barang</span></div>
        </div>
        <span class="pill {{ $location->isCheckOverdue() ? 'warn' : 'ok' }}">{{ $location->last_checked_at ? 'Dicek '.$location->last_checked_at->translatedFormat('j M') : 'Belum dicek' }}</span>
    </div>
    <div class="btn-row" style="margin-top:16px">
        <a href="{{ route('items.create', ['ruangan' => $location->id]) }}" class="btn soft">@include('partials.icon', ['name' => 'camera', 'size' => 18]) Tambah</a>
        <a href="{{ route('opname.create', $location) }}" class="btn dark">@include('partials.icon', ['name' => 'check-list', 'size' => 18]) Cek</a>
    </div>
</div>

@if ($items->isEmpty())
    <div class="card empty">@include('partials.icon', ['name' => 'box', 'size' => 32])<strong>Kosong</strong></div>
@else
    <div class="tiles">
        @foreach ($items as $item) @include('partials.item-tile') @endforeach
    </div>
@endif
@endsection
