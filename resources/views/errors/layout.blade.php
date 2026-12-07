<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title }} · Jepret</title>
    <link rel="icon" href="/icon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
<main class="login" style="text-align:center;justify-items:center">
    <span class="logo">{!! \App\Support\Icon::svg($icon, 24) !!}</span>
    <div class="num" style="font-size:72px">{{ $code }}</div>
    <h1 style="font-size:22px;font-weight:600;letter-spacing:-.02em">{{ $title }}</h1>
    <p class="muted" style="max-width:320px">{{ $text }}</p>
    <div class="stack" style="width:100%;max-width:320px">
        @if ($code === 419)
            <a href="{{ url()->previous() }}" class="btn dark block">Muat ulang halaman</a>
        @else
            <a href="{{ url('/') }}" class="btn dark block">Ke beranda</a>
            <a href="javascript:history.back()" class="btn block">Kembali</a>
        @endif
    </div>
</main>
</body>
</html>
