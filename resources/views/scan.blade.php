@extends('layouts.app', ['title' => 'Cari Label'])

@section('content')
<div class="scanner" id="scanner" data-find="{{ route('scan.find') }}">
    <video playsinline muted></video>
    <div class="frame" hidden></div>
    <div class="laser" hidden></div>
    <button class="btn" id="scan-start" style="position:relative">@include('partials.icon', ['name' => 'qr', 'size' => 20]) Buka kamera</button>
</div>
<p id="scan-status" class="center small muted">Arahkan ke label QR</p>

<div id="scan-fallback" class="banner info" hidden>
    @include('partials.icon', ['name' => 'camera', 'size' => 20])
    <span>Pakai kamera bawaan HP, lalu ketuk link yang muncul.</span>
</div>

<form method="get" action="{{ route('scan.find') }}" class="search">
    @include('partials.icon', ['name' => 'search', 'size' => 20])
    <input class="code" name="kode" value="{{ old('kode') }}" placeholder="Ketik kode, mis. 7" autocapitalize="characters" required aria-label="Kode label" style="font-size:16px">
    <button class="circle-btn dark" style="margin-right:5px" aria-label="Cari">@include('partials.icon', ['name' => 'chev', 'size' => 20])</button>
</form>
@endsection
