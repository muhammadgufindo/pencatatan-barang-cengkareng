@extends('layouts.app', ['title' => 'Lainnya'])

@section('content')
<div class="card row">
    <span class="media thumb" style="border-radius:50%">@include('partials.icon', ['name' => 'user'])</span>
    <div class="grow">
        <div class="bold">{{ auth()->user()->name }}</div>
        <div class="small muted">{{ auth()->user()->role->label() }}</div>
    </div>
    <form method="post" action="{{ route('logout') }}">@csrf
        <button class="btn sm soft">@include('partials.icon', ['name' => 'logout', 'size' => 16]) Keluar akun</button>
    </form>
</div>

<nav class="card flush list menu">
    @foreach ([
        ['locations.index', 'door', 'Ruangan & cek ruangan'],
        ['shopping', 'cart', 'Daftar belanja'],
        ['reports.index', 'chart', 'Laporan'],
        ['labels.sheet', 'qr', 'Cetak label'],
    ] as [$route, $icon, $label])
        <a class="li" href="{{ route($route) }}"><span class="ic">@include('partials.icon', ['name' => $icon, 'size' => 20])</span><span class="t">{{ $label }}</span>@include('partials.icon', ['name' => 'chev', 'size' => 18])</a>
    @endforeach
    @can('admin')
        <a class="li" href="{{ route('users.index') }}"><span class="ic">@include('partials.icon', ['name' => 'users', 'size' => 20])</span><span class="t">Petugas</span>@include('partials.icon', ['name' => 'chev', 'size' => 18])</a>
    @endcan
</nav>

<section>
    <div class="sec"><h2>Kategori</h2></div>
    <div class="chips wrap">
        @foreach ($categories as $c)
            <a class="chip" href="{{ route('items.index', ['kategori' => $c->id]) }}">@include('partials.icon', ['name' => $c->icon, 'size' => 18]) {{ $c->name }} <span class="count">{{ $c->items_count }}</span></a>
        @endforeach
    </div>
    @can('admin')
        <details class="card on-white add-form" style="margin-top:12px" @if($errors->any()) open @endif>
        <summary class="btn block">@include('partials.icon', ['name' => 'plus', 'size' => 18]) Tambah kategori</summary>
        <form method="post" action="{{ route('categories.store') }}" class="stack" style="margin-top:12px">
            @csrf
            <input class="input" name="name" placeholder="Nama kategori, mis. Alat Tulis" maxlength="60" required aria-label="Nama kategori">
            <span class="small muted">Pilih ikon</span>
            <div class="chips wrap">
                @foreach (\App\Support\Icon::CATEGORY as $icon)
                    <label class="chip" style="padding:0 12px" aria-label="{{ $icon }}"><input type="radio" name="icon" value="{{ $icon }}" @checked($loop->first)>@include('partials.icon', ['name' => $icon, 'size' => 18])</label>
                @endforeach
            </div>
            @error('name') <span class="error">{{ $message }}</span> @enderror
            <button class="btn dark">Simpan kategori</button>
        </form>
        </details>
    @endcan
</section>

<section>
    <div class="sec"><h2>Notifikasi</h2></div>
    <div class="card stack">
        <p class="small muted">Bunyi + pesan saat stok barang habis atau menyentuh batas minimum, dari mutasi siapa pun.</p>
        <button type="button" class="btn dark block" id="notify-enable">@include('partials.icon', ['name' => 'alert', 'size' => 18]) Aktifkan & tes bunyi</button>
        <p class="tiny muted center" id="notify-status"></p>
    </div>
</section>

@if (config('app.demo'))
    <section>
        <div class="sec"><h2>Mode demo</h2></div>
        <form method="post" action="{{ route('login.demo', auth()->user()->isAdmin() ? 'petugas' : 'admin') }}" data-busy="Mengganti…">
            @csrf
            <button class="btn block">@include('partials.icon', ['name' => 'switch', 'size' => 18]) Ganti ke {{ auth()->user()->isAdmin() ? 'Petugas' : 'Kepala Bagian' }}</button>
        </form>
    </section>
@endif
@endsection
