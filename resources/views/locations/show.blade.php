@extends('layouts.app', ['title' => $location->name, 'back' => route('locations.index')])

@section('content')
<div class="card stack">
    <div class="row between">
        <div>
            <div class="small muted bold">{{ $location->area ?? 'Ruangan' }}</div>
            <div style="font-size:22px;font-weight:800">{{ $items->count() }} barang</div>
            <div class="small {{ $location->isCheckOverdue() ? '' : 'muted' }}" @if($location->isCheckOverdue()) style="color:var(--warn);font-weight:650" @endif>
                {{ $location->last_checked_at ? 'Terakhir dicek '.$location->last_checked_at->translatedFormat('j M Y, H.i') : 'Belum pernah dicek' }}
            </div>
        </div>
        <span style="font-size:44px">🚪</span>
    </div>
    <a href="{{ route('opname.create', $location) }}" class="btn primary block">✅ Cek ruangan sekarang</a>
    <div class="btn-row">
        <a href="{{ route('items.create', ['ruangan' => $location->id]) }}" class="btn soft sm">📷 Barang baru di sini</a>
        <a href="{{ route('labels.sheet', ['ruangan' => $location->id]) }}" class="btn soft sm">🏷️ Cetak semua label</a>
    </div>
</div>

@if ($items->isEmpty())
    <div class="card empty"><div class="emo">📭</div><strong>Ruangan masih kosong</strong>Jepret barang pertama di ruangan ini.</div>
@else
    <div class="card flush list">
        @foreach ($items as $item) @include('partials.item-row') @endforeach
    </div>
@endif
@endsection
