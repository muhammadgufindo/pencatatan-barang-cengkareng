@extends('layouts.app', ['title' => 'Masuk', 'bare' => true])

@section('content')
<div class="login">
    <div class="brand">
        <span class="logo">@include('partials.icon', ['name' => 'camera', 'size' => 28])</span>
        <span><b>Jepret</b><span class="muted small">Inventaris Bagian Rumah Tangga</span></span>
    </div>

    <div class="login-art" aria-hidden="true">
        <div class="polaroid"><span>🪑</span></div>
        <div class="polaroid"><span>🧻</span></div>
        <div class="polaroid"><span>🦽</span></div>
    </div>

    <div>
        <h1 style="font-size:24px;font-weight:800;letter-spacing:-.02em">Foto barangnya, beres catatannya.</h1>
        <p class="muted" style="margin-top:6px">Tidak perlu lagi foto → Google Drive → ketik ulang di spreadsheet.</p>
    </div>

    @if ($demo)
        <div class="demo-box">
            <div class="small bold">👋 Mode demo: langsung coba tanpa mengetik</div>
            <form method="post" action="{{ route('login.demo', 'petugas') }}">@csrf
                <button class="btn primary block">Masuk sebagai Petugas</button>
            </form>
            <form method="post" action="{{ route('login.demo', 'admin') }}">@csrf
                <button class="btn soft block">Masuk sebagai Kepala RT</button>
            </form>
        </div>
        <div class="divider">atau pakai akun</div>
    @endif

    <form method="post" action="{{ route('login') }}" class="stack">
        @csrf
        <div class="field">
            <label for="email">Email</label>
            <input class="input @error('email') invalid @enderror" type="email" id="email" name="email" value="{{ old('email', $demo ? 'petugas@rt.test' : '') }}" autocomplete="username" required>
            @error('email') <span class="error">{{ $message }}</span> @enderror
        </div>
        <div class="field">
            <label for="password">Kata sandi</label>
            <input class="input" type="password" id="password" name="password" autocomplete="current-password" required>
            @if ($demo) <span class="hint">Akun demo: petugas@rt.test / admin@rt.test, sandi <b>password</b></span> @endif
        </div>
        <button class="btn {{ $demo ? '' : 'primary' }} block">Masuk</button>
    </form>
</div>
@endsection
