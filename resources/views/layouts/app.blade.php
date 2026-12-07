<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f3f4ef">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <link rel="preload" href="/fonts/plus-jakarta-sans.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<div class="app">
    @unless ($bare ?? false)
        <header class="topbar">
            @isset($back)
                <a href="{{ $back }}" class="back" aria-label="Kembali">@include('partials.icon', ['name' => 'back', 'size' => 20])</a>
            @endisset
            <h1>{{ $title ?? config('app.name') }}</h1>
            @yield('actions')
        </header>
    @endunless

    <main class="page">
        @yield('content')
    </main>
</div>

@if (session('toast'))
    <div class="toast" role="status">{{ session('toast') }}</div>
@endif

@auth
    @php($here = request()->route()?->getName())
    <nav class="bottom-nav" aria-label="Menu utama">
        <ul>
            <li><a href="{{ route('dashboard') }}" @if($here === 'dashboard') aria-current="page" @endif>@include('partials.icon', ['name' => 'home'])Beranda</a></li>
            <li><a href="{{ route('items.index') }}" @if(str_starts_with($here, 'items.') && $here !== 'items.create') aria-current="page" @endif>@include('partials.icon', ['name' => 'box'])Barang</a></li>
            <li>
                {{-- Satu tap langsung buka kamera belakang HP --}}
                <label class="fab" for="quick-cam">
                    <span class="circle">@include('partials.icon', ['name' => 'camera', 'size' => 30])</span>
                    Jepret
                </label>
                <input id="quick-cam" type="file" accept="image/*" capture="environment" class="sr-only" data-target="{{ route('items.create') }}" tabindex="-1">
            </li>
            <li><a href="{{ route('scan') }}" @if($here === 'scan') aria-current="page" @endif>@include('partials.icon', ['name' => 'scan'])Scan</a></li>
            <li><a href="{{ route('more') }}" @if(in_array($here, ['more', 'locations.index', 'locations.show', 'reports.index', 'movements.index', 'shopping', 'users.index', 'opname.create'])) aria-current="page" @endif>@include('partials.icon', ['name' => 'menu'])Lainnya</a></li>
        </ul>
    </nav>
@endauth

<script src="/js/app.js?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</body>
</html>
