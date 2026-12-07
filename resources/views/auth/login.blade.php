@extends('layouts.app', ['title' => 'Masuk', 'bare' => true])

@section('content')
<div class="login">
    <div class="row between">
        <span class="logo">@include('partials.icon', ['name' => 'camera', 'size' => 24])</span>
        <span class="pill plain">Bagian Rumah Tangga</span>
    </div>

    <h1 class="wordmark">Jepret.<br><span class="muted">Foto, catat, beres.</span></h1>

    <div class="collage" aria-hidden="true">
        @foreach ([['chair', 0, '12 unit'], ['medical', 2, 'Dipinjam'], ['drop', 1, 'Menipis']] as [$icon, $tint, $pill])
            <span class="media" style="background: {{ \App\Support\Icon::TINTS[$tint] }}">
                @include('partials.icon', ['name' => $icon, 'size' => 44, 'stroke' => 1.25])
                <span class="pill on-media {{ $pill === 'Dipinjam' ? 'info' : ($pill === 'Menipis' ? 'warn' : 'plain') }}">{{ $pill }}</span>
            </span>
        @endforeach
    </div>

    @if ($demo)
        <div class="stack" style="gap:10px">
            <form method="post" action="{{ route('login.demo', 'petugas') }}" data-busy="Masuk…">@csrf
                <button class="btn dark block">Coba sebagai Petugas</button>
            </form>
            <form method="post" action="{{ route('login.demo', 'admin') }}" data-busy="Masuk…">@csrf
                <button class="btn block">Coba sebagai Kepala Bagian</button>
            </form>
        </div>
    @endif

    <details class="more" @if(! $demo || $errors->any()) open @endif>
        <summary>@include('partials.icon', ['name' => 'user', 'size' => 16]) Masuk dengan akun</summary>
        <form method="post" action="{{ route('login') }}" class="stack" style="margin-top:12px" data-busy="Masuk…">
            @csrf
            <input class="input @error('email') invalid @enderror" type="email" name="email" value="{{ old('email') }}" placeholder="Email" autocomplete="username" required aria-label="Email">
            <input class="input" type="password" name="password" placeholder="Kata sandi" autocomplete="current-password" required aria-label="Kata sandi">
            @error('email') <span class="error">{{ $message }}</span> @enderror
            <button class="btn dark block">Masuk</button>
            @if ($demo) <span class="tiny muted center">Demo: petugas@rt.test · admin@rt.test · sandi password</span> @endif
        </form>
    </details>
</div>
@endsection
