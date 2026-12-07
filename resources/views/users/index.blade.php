@extends('layouts.app', ['title' => 'Petugas', 'back' => route('more')])

@section('content')
<div class="card flush list">
    @foreach ($users as $u)
        <div class="li">
            <span class="media thumb" style="border-radius:50%">@include('partials.icon', ['name' => 'user'])</span>
            <span class="grow">
                <span class="t" style="display:block">{{ $u->name }}</span>
                <span class="s">{{ $u->role->label() }} · {{ $u->movements_count }} catatan</span>
            </span>
            @unless ($u->is(auth()->user()))
                <form method="post" action="{{ route('users.destroy', $u) }}" data-confirm="Hapus akun {{ $u->name }}?">
                    @csrf @method('delete')
                    <button class="circle-btn" style="background:var(--sunken)" aria-label="Hapus {{ $u->name }}">@include('partials.icon', ['name' => 'trash', 'size' => 16])</button>
                </form>
            @endunless
        </div>
    @endforeach
</div>

<form method="post" action="{{ route('users.store') }}" class="card stack on-white">
    @csrf
    <div class="sec" style="margin:0"><h2>Petugas baru</h2></div>
    <input class="input" name="name" placeholder="Nama" value="{{ old('name') }}" required maxlength="80" aria-label="Nama">
    <input class="input" type="email" name="email" placeholder="Email" value="{{ old('email') }}" required aria-label="Email">
    <input class="input" type="password" name="password" placeholder="Kata sandi" required minlength="8" autocomplete="new-password" aria-label="Kata sandi">
    <div class="segmented" style="background:var(--sunken)">
        @foreach ($roles as $r)
            <label><input type="radio" name="role" value="{{ $r->value }}" @checked(old('role', 'petugas') === $r->value)>{{ $r->label() }}</label>
        @endforeach
    </div>
    @foreach ($errors->all() as $e) <span class="error">{{ $e }}</span> @endforeach
    <button class="btn dark">Simpan</button>
</form>
@endsection
