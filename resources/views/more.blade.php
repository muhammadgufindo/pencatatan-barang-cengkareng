@extends('layouts.app', ['title' => 'Lainnya'])

@section('content')
<div class="card row">
    <span class="media thumb" style="border-radius:50%">@include('partials.icon', ['name' => 'user'])</span>
    <div class="grow">
        <div class="bold">{{ auth()->user()->name }}</div>
        <div class="small muted">{{ auth()->user()->role->label() }}</div>
    </div>
    <form method="post" action="{{ route('logout') }}">@csrf
        <button class="circle-btn" style="background:var(--sunken)" aria-label="Keluar">@include('partials.icon', ['name' => 'logout', 'size' => 18])</button>
    </form>
</div>

<nav class="card flush list menu">
    @foreach ([
        ['locations.index', 'door', 'Ruangan'],
        ['shopping', 'cart', 'Daftar belanja'],
        ['movements.index', 'history', 'Riwayat'],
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
        <form method="post" action="{{ route('categories.store') }}" class="card stack on-white" style="margin-top:12px">
            @csrf
            <input class="input" name="name" placeholder="Kategori baru" maxlength="60" required aria-label="Nama kategori">
            <div class="chips wrap">
                @foreach (\App\Support\Icon::CATEGORY as $icon)
                    <label class="chip" style="padding:0 12px" aria-label="{{ $icon }}"><input type="radio" name="icon" value="{{ $icon }}" @checked($loop->first)>@include('partials.icon', ['name' => $icon, 'size' => 18])</label>
                @endforeach
            </div>
            @error('name') <span class="error">{{ $message }}</span> @enderror
            <button class="btn dark">Tambah</button>
        </form>
    @endcan
</section>

@if (config('app.demo'))
    <section>
        <div class="sec"><h2>Mode demo</h2></div>
        <form method="post" action="{{ route('login.demo', auth()->user()->isAdmin() ? 'petugas' : 'admin') }}" data-busy="Mengganti…">
            @csrf
            <button class="btn block">@include('partials.icon', ['name' => 'switch', 'size' => 18]) Ganti ke {{ auth()->user()->isAdmin() ? 'Petugas' : 'Kepala RT' }}</button>
        </form>
    </section>
@endif
@endsection
