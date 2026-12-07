@extends('layouts.app', ['title' => 'Ruangan', 'back' => route('more')])

@section('content')
<div class="card flush list">
    @foreach ($locations as $room)
        <a href="{{ route('locations.show', $room) }}" class="li">
            <span class="media thumb">@include('partials.icon', ['name' => 'door'])</span>
            <span class="grow">
                <span class="t" style="display:block">{{ $room->name }}</span>
                <span class="s">{{ $room->items_count }} barang · {{ $room->last_checked_at ? 'dicek '.$room->last_checked_at->diffForHumans() : 'belum pernah dicek' }}@if ($room->attention_count) · <b style="color:var(--warn)">{{ $room->attention_count }} perlu perhatian</b>@endif</span>
            </span>
            @include('partials.icon', ['name' => 'chev', 'size' => 18])
        </a>
    @endforeach
</div>

@can('admin')
<details class="card on-white add-form" @if($errors->any()) open @endif>
<summary class="btn block">@include('partials.icon', ['name' => 'plus', 'size' => 18]) Tambah ruangan</summary>
<form method="post" action="{{ route('locations.store') }}" class="stack" style="margin-top:12px">
    @csrf
    <input class="input" name="name" placeholder="Nama ruangan" required maxlength="80" value="{{ old('name') }}" aria-label="Nama ruangan">
    <input class="input" name="area" placeholder="Gedung / lantai" maxlength="80" value="{{ old('area') }}" aria-label="Gedung atau lantai">
    @error('name') <span class="error">{{ $message }}</span> @enderror
    <button class="btn dark">Simpan ruangan</button>
</form>
</details>
@endcan
@endsection
