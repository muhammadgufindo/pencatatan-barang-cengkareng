@extends('layouts.app', ['title' => 'Barang'])

@section('actions')
    <a href="{{ route('items.create') }}" class="circle-btn dark" aria-label="Tambah barang">@include('partials.icon', ['name' => 'plus', 'size' => 20])</a>
@endsection

@section('content')
<form method="get" action="{{ route('items.index') }}" class="tools" data-live role="search">
    <label class="search">
        @include('partials.icon', ['name' => 'search', 'size' => 20])
        <span class="sr-only">Cari barang</span>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari barang" autocomplete="off" enterkeyhint="search">
    </label>
    <div class="chips">
        @foreach (['semua' => 'Semua', 'habis' => 'Habis pakai', 'aset' => 'Aset', 'menipis' => 'Menipis', 'rusak' => 'Rusak', 'dipinjam' => 'Dipinjam'] as $key => $label)
            <label class="chip" aria-current="{{ $filter === $key ? 'true' : 'false' }}">
                <input type="radio" name="f" value="{{ $key }}" @checked($filter === $key)> {{ $label }}
            </label>
        @endforeach
    </div>
    <div class="grid-2">
        <select name="ruangan" class="input" aria-label="Ruangan" style="min-height:46px;padding-top:10px;padding-bottom:10px;border-radius:999px">
            <option value="">Semua ruangan</option>
            @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(request('ruangan') == $l->id)>{{ $l->name }}</option>@endforeach
        </select>
        <select name="kategori" class="input" aria-label="Kategori" style="min-height:46px;padding-top:10px;padding-bottom:10px;border-radius:999px">
            <option value="">Semua kategori</option>
            @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('kategori') == $c->id)>{{ $c->name }}</option>@endforeach
        </select>
    </div>
</form>

<div id="results" style="transition:opacity .15s">
    @include('items._list')
</div>
@endsection
