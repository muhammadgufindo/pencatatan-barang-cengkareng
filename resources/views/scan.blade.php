@extends('layouts.app', ['title' => 'Scan label'])

@section('content')
<div class="scanner" id="scanner" data-find="{{ route('scan.find') }}">
    <video playsinline muted></video>
    <div class="frame" hidden></div>
    <div class="laser" hidden></div>
    <div class="stack" style="position:relative;padding:24px;gap:14px;justify-items:center">
        <button class="btn primary" id="scan-start">📷 Buka kamera</button>
    </div>
</div>
<p id="scan-status" class="center small muted bold">Arahkan kamera ke label QR yang tertempel di barang.</p>

<div id="scan-fallback" class="notice info" hidden>
    <span class="emo">💡</span>
    <span>Browser ini belum bisa membaca QR langsung. Tidak masalah: buka <b>aplikasi Kamera bawaan HP</b>, arahkan ke label, lalu ketuk link yang muncul. Halaman barangnya langsung terbuka.</span>
</div>

<form method="get" action="{{ route('scan.find') }}" class="card stack">
    <label for="kode" class="bold">Atau ketik kode di label</label>
    <div class="row">
        <input class="input grow code" id="kode" name="kode" value="{{ old('kode') }}" placeholder="BRG-0007 atau cukup 7" inputmode="text" autocapitalize="characters" required>
        <button class="btn primary">Cari</button>
    </div>
</form>
@endsection
