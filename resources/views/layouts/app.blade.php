<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#efefec">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icon-192.png">
    <link rel="preload" href="/fonts/plus-jakarta-sans.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="{{ ($formPage ?? false) ? 'form-page' : '' }}" data-max-upload="{{ \Illuminate\Http\UploadedFile::getMaxFilesize() }}" @auth data-notify="{{ route('notifications.stream') }}" data-notify-since="{{ (int) \App\Models\Movement::max('id') }}" @endauth>
<div class="app">
    @unless ($bare ?? false)
        <header class="topbar">
            @isset($back)
                <a href="{{ $back }}" class="circle-btn" aria-label="Kembali">@include('partials.icon', ['name' => 'back', 'size' => 20])</a>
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
    <div class="toast" role="status"><span class="ok">@include('partials.icon', ['name' => 'check', 'size' => 16, 'stroke' => 2.5])</span>{{ session('toast') }}</div>
@endif

@auth
    @php
        $here = request()->route()?->getName() ?? '';
    @endphp
    <nav class="bottom-nav" aria-label="Menu utama">
        <a href="{{ route('dashboard') }}" class="side-brand"><span class="logo" style="width:36px;height:36px;border-radius:12px">@include('partials.icon', ['name' => 'camera', 'size' => 18])</span><span><b>Jepret</b><small>Bagian Rumah Tangga</small></span></a>
        <ul>
            <li><a href="{{ route('dashboard') }}" @if($here === 'dashboard') aria-current="page" @endif>@include('partials.icon', ['name' => 'home'])Beranda</a></li>
            <li><a href="{{ route('items.index') }}" @if(str_starts_with($here, 'items.')) aria-current="page" @endif>@include('partials.icon', ['name' => 'box'])Barang</a></li>
            <li>
                {{-- Aksi harian paling sering: scan label QR di barang --}}
                <a class="fab" href="{{ route('scan') }}" @if($here === 'scan') aria-current="page" @endif>
                    <span class="dot">@include('partials.icon', ['name' => 'scan', 'size' => 26])</span>
                    Scan
                </a>
            </li>
            <li><a href="{{ route('movements.index') }}" @if(str_starts_with($here, 'movements.')) aria-current="page" @endif>@include('partials.icon', ['name' => 'mutasi'])Mutasi</a></li>
            <li><a href="{{ route('more') }}" @if(in_array($here, ['more', 'notifications.index', 'reports.index', 'shopping', 'users.index', 'locations.index', 'locations.show', 'opname.create'])) aria-current="page" @endif>@include('partials.icon', ['name' => 'grid'])Lainnya</a></li>
        </ul>
    </nav>
    {{-- Tombol "Barang baru" di mana pun cukup <label for="quick-cam">: satu tap langsung kamera belakang HP --}}
    <input id="quick-cam" type="file" accept="image/*" capture="environment" class="sr-only" data-target="{{ route('items.create') }}" tabindex="-1">
@endauth

<script src="/js/app.js?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</body>
</html>
