@extends('layouts.app', ['title' => 'Ruangan', 'back' => route('more')])

@section('content')
<div class="card flush list">
    @foreach ($locations as $room)
        <a href="{{ route('locations.show', $room) }}" class="item-row">
            <span class="thumb">🚪</span>
            <span class="grow">
                <span class="name" style="display:block">{{ $room->name }}</span>
                <span class="meta">{{ $room->items_count }} barang · {{ $room->last_checked_at ? 'dicek '.$room->last_checked_at->diffForHumans() : 'belum pernah dicek' }}</span>
            </span>
            @if ($room->attention_count) <span class="badge warn">{{ $room->attention_count }} perlu perhatian</span>
            @elseif ($room->isCheckOverdue() && $room->items_count) <span class="badge">Perlu dicek</span>
            @else <span class="badge ok">Aman</span> @endif
        </a>
    @endforeach
</div>

@can('admin')
<form method="post" action="{{ route('locations.store') }}" class="card stack">
    @csrf
    <h2 class="bold">+ Tambah ruangan</h2>
    <div class="grid-2">
        <input class="input" name="name" placeholder="Nama, mis. Ruang Mawar" required maxlength="80" value="{{ old('name') }}">
        <input class="input" name="area" placeholder="Gedung / lantai" maxlength="80" value="{{ old('area') }}">
    </div>
    @error('name') <span class="error">{{ $message }}</span> @enderror
    <button class="btn soft">Simpan ruangan</button>
</form>
@endcan
@endsection
