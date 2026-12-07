@extends('layouts.app', ['title' => 'Ruangan', 'back' => route('more')])

@section('content')
<div class="card flush list">
    @foreach ($locations as $room)
        <a href="{{ route('locations.show', $room) }}" class="li">
            <span class="media thumb">@include('partials.icon', ['name' => 'door'])</span>
            <span class="grow">
                <span class="t" style="display:block">{{ $room->name }}</span>
                <span class="s">{{ $room->items_count }} barang · {{ $room->last_checked_at ? 'dicek '.$room->last_checked_at->diffForHumans() : 'belum dicek' }}</span>
            </span>
            @if ($room->attention_count) <span class="pill warn">{{ $room->attention_count }}</span>
            @elseif ($room->isCheckOverdue() && $room->items_count) <span class="pill plain">Cek</span> @endif
        </a>
    @endforeach
</div>

@can('admin')
<form method="post" action="{{ route('locations.store') }}" class="card stack on-white">
    @csrf
    <div class="sec" style="margin:0"><h2>Ruangan baru</h2></div>
    <input class="input" name="name" placeholder="Nama ruangan" required maxlength="80" value="{{ old('name') }}" aria-label="Nama ruangan">
    <input class="input" name="area" placeholder="Gedung / lantai" maxlength="80" value="{{ old('area') }}" aria-label="Gedung atau lantai">
    @error('name') <span class="error">{{ $message }}</span> @enderror
    <button class="btn dark">Simpan</button>
</form>
@endcan
@endsection
