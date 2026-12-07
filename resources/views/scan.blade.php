@extends('layouts.app', ['title' => 'Scan'])

@section('content')
<div id="scan-page" data-find="{{ route('scan.find') }}">
    @include('partials.scanner', ['autostart' => true])
</div>

<form method="get" action="{{ route('scan.find') }}" class="search">
    @include('partials.icon', ['name' => 'search', 'size' => 20])
    <input class="code" name="kode" value="{{ old('kode') }}" placeholder="Kode BRG / barcode" autocapitalize="characters" required aria-label="Kode barang atau barcode" style="font-size:16px">
    <button class="circle-btn dark" style="margin-right:5px" aria-label="Cari">@include('partials.icon', ['name' => 'chev', 'size' => 20])</button>
</form>

<section>
    <div class="sec"><h2>Yang bisa di-scan</h2></div>
    <div class="card scan-help">
        @if ($sample)
            <div class="qr-sample">
                {!! \App\Support\Qr::svg(route('items.show', $sample), 132) !!}
                <div>
                    <div class="code" style="font-size:15px">{{ $sample->code }}</div>
                    <div class="small">{{ $sample->fullName() }}</div>
                    <div class="tiny muted">Contoh label · coba scan dari HP lain</div>
                </div>
            </div>
        @endif
        <div class="li" style="padding:12px 0 0">
            <span class="ic-round">@include('partials.icon', ['name' => 'qr', 'size' => 20])</span>
            <span class="grow"><span class="t" style="display:block">QR label Jepret</span><span class="s">Ditempel di barang · berisi kode BRG</span></span>
        </div>
        <div class="li" style="padding:12px 0 0;border:0">
            <span class="ic-round">@include('partials.icon', ['name' => 'scan', 'size' => 20])</span>
            <span class="grow"><span class="t" style="display:block">Barcode kemasan</span><span class="s">EAN/UPC dari pabrik · isi dulu di data barang</span></span>
        </div>
        <a href="{{ route('labels.sheet') }}" class="btn dark block" style="margin-top:14px">@include('partials.icon', ['name' => 'printer', 'size' => 18]) Cetak label QR</a>
    </div>
</section>
@endsection
