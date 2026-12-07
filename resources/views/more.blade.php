@extends('layouts.app', ['title' => 'Lainnya'])

@section('content')
<div class="card row">
    <span class="thumb" style="background:var(--primary-soft);font-size:22px">{{ auth()->user()->isAdmin() ? '🧑‍💼' : '🧑‍🔧' }}</span>
    <div class="grow">
        <div class="bold">{{ auth()->user()->name }}</div>
        <div class="small muted">{{ auth()->user()->role->label() }} · {{ auth()->user()->email }}</div>
    </div>
</div>

<nav class="card flush list menu">
    <a href="{{ route('locations.index') }}"><span class="emo">🚪</span>Ruangan & cek ruangan<span class="chev">@include('partials.icon', ['name' => 'chev', 'size' => 18])</span></a>
    <a href="{{ route('shopping') }}"><span class="emo">🛒</span>Daftar belanja<span class="chev">@include('partials.icon', ['name' => 'chev', 'size' => 18])</span></a>
    <a href="{{ route('movements.index') }}"><span class="emo">🗒️</span>Riwayat semua catatan<span class="chev">@include('partials.icon', ['name' => 'chev', 'size' => 18])</span></a>
    <a href="{{ route('reports.index') }}"><span class="emo">📊</span>Laporan, Excel & impor<span class="chev">@include('partials.icon', ['name' => 'chev', 'size' => 18])</span></a>
    <a href="{{ route('labels.sheet') }}"><span class="emo">🏷️</span>Cetak label QR<span class="chev">@include('partials.icon', ['name' => 'chev', 'size' => 18])</span></a>
    @can('admin')
        <a href="{{ route('users.index') }}"><span class="emo">👥</span>Kelola petugas<span class="chev">@include('partials.icon', ['name' => 'chev', 'size' => 18])</span></a>
    @endcan
</nav>

<section>
    <div class="section-title"><h2>Kategori</h2></div>
    <div class="chips wrap">
        @foreach ($categories as $c)
            <a class="chip" href="{{ route('items.index', ['kategori' => $c->id]) }}">{{ $c->icon }} {{ $c->name }} <span class="muted">{{ $c->items_count }}</span></a>
        @endforeach
    </div>
    @can('admin')
        <form method="post" action="{{ route('categories.store') }}" class="row" style="margin-top:10px">
            @csrf
            <input class="input" name="icon" placeholder="🧴" maxlength="16" style="width:68px;text-align:center" aria-label="Ikon emoji">
            <input class="input grow" name="name" placeholder="Kategori baru" maxlength="60" required aria-label="Nama kategori">
            <button class="btn soft">Tambah</button>
        </form>
        @error('name') <span class="error">{{ $message }}</span> @enderror
    @endcan
</section>

<div class="notice info">
    <span class="emo">📲</span>
    <span>Pasang di layar utama HP: buka menu browser → <b>Tambahkan ke layar utama</b>. Jepret akan terbuka seperti aplikasi biasa.</span>
</div>

<form method="post" action="{{ route('logout') }}">
    @csrf
    <button class="btn ghost block" style="color:var(--bad)">Keluar</button>
</form>
@endsection
