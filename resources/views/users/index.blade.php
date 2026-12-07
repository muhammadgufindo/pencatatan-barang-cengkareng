@extends('layouts.app', ['title' => 'Petugas', 'back' => route('more')])

@section('content')
<div class="card flush list">
    @foreach ($users as $u)
        <div class="item-row">
            <span class="thumb" style="font-size:22px">{{ $u->isAdmin() ? '🧑‍💼' : '🧑‍🔧' }}</span>
            <span class="grow">
                <span class="name" style="display:block">{{ $u->name }}</span>
                <span class="meta">{{ $u->role->label() }} · {{ $u->email }} · {{ $u->movements_count }} catatan</span>
            </span>
            @unless ($u->is(auth()->user()))
                <form method="post" action="{{ route('users.destroy', $u) }}" data-confirm="Hapus akun {{ $u->name }}?">
                    @csrf @method('delete')
                    <button class="icon-btn" aria-label="Hapus {{ $u->name }}">@include('partials.icon', ['name' => 'close', 'size' => 16])</button>
                </form>
            @endunless
        </div>
    @endforeach
</div>

<form method="post" action="{{ route('users.store') }}" class="card stack">
    @csrf
    <h2 class="bold">+ Tambah petugas</h2>
    <input class="input" name="name" placeholder="Nama lengkap" value="{{ old('name') }}" required maxlength="80">
    <input class="input" type="email" name="email" placeholder="Email" value="{{ old('email') }}" required>
    <input class="input" type="password" name="password" placeholder="Kata sandi (min. 8)" required minlength="8" autocomplete="new-password">
    <div class="segmented">
        @foreach ($roles as $r)
            <label><input type="radio" name="role" value="{{ $r->value }}" @checked(old('role', 'petugas') === $r->value)><strong>{{ $r->label() }}</strong><span>{{ $r === \App\Enums\Role::Admin ? 'Bisa hapus & kelola' : 'Catat & cek barang' }}</span></label>
        @endforeach
    </div>
    @foreach ($errors->all() as $e) <span class="error">{{ $e }}</span> @endforeach
    <button class="btn primary">Simpan</button>
</form>
@endsection
