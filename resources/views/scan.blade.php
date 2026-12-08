@extends('layouts.app', ['title' => 'Scan'])

@section('content')
<div id="scan-page" data-find="{{ route('scan') }}">
    @include('partials.scanner', ['autostart' => true])
</div>

<form method="get" action="{{ route('scan') }}" class="search">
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
@if ($item)
    @php
        $canOut = $item->stock > 0;
        $type = old('type', $canOut && $item->isConsumable() ? 'keluar' : 'masuk');
        if (! $canOut) { $type = 'masuk'; }
    @endphp
    {{-- Hasil scan: langsung catat keluar/masuk tanpa membuka halaman detail --}}
    <dialog class="sheet" id="sheet-scan" data-autoshow data-scan-result tabindex="-1" aria-label="{{ $item->fullName() }}">
        <div class="sheet-handle"></div>
        <form method="post" action="{{ route('movements.store', $item) }}" class="sheet-body">
            @csrf
            <input type="hidden" name="kembali" value="scan">
            <div class="li" style="padding:0">
                @include('partials.media', ['item' => $item, 'class' => 'thumb'])
                <span class="grow" style="min-width:0">
                    <span class="t" style="display:block">{{ $item->fullName() }}</span>
                    <span class="s">{{ $item->code }} · {{ $item->location->name }}</span>
                </span>
                <button type="button" class="circle-btn" data-close aria-label="Tutup">@include('partials.icon', ['name' => 'close', 'size' => 18])</button>
            </div>
            <div class="scan-stock"><span class="num">{{ number_format($item->stock, 0, ',', '.') }}</span><span class="unit">{{ $item->unit }}</span>
                @if ($item->isLow()) <span class="pill warn">menipis</span> @endif
            </div>
            <div class="seg" role="radiogroup" aria-label="Jenis">
                <label><input type="radio" name="type" value="keluar" data-max="{{ $item->stock }}" @checked($type === 'keluar') @disabled(! $canOut)>@include('partials.icon', ['name' => 'out', 'size' => 18]) Keluar</label>
                <label><input type="radio" name="type" value="masuk" @checked($type === 'masuk')>@include('partials.icon', ['name' => 'in', 'size' => 18]) Masuk</label>
            </div>
            <div class="field">
                @include('partials.stepper', ['name' => 'qty', 'id' => 'scan-qty', 'value' => old('qty', 1), 'min' => 1, 'max' => $type === 'keluar' ? $item->stock : null])
                @error('qty') <span class="error center">{{ $message }}</span> @enderror
            </div>
            <select class="input" name="to_location_id" aria-label="Untuk ruangan" data-scan-only="keluar" @if($type !== 'keluar') hidden disabled @endif>
                <option value="">Untuk ruangan mana? (opsional)</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('to_location_id') == $l->id)>{{ $l->name }}</option>@endforeach
            </select>
            <button class="btn dark block">Simpan</button>
            <div class="actions">
                <a href="{{ route('items.show', [$item, 'aksi' => 'pindah']) }}"><span class="ic">@include('partials.icon', ['name' => 'truck'])</span>Pindah</a>
                @if ($item->isOnLoan())
                    <a href="{{ route('items.show', [$item, 'aksi' => 'kembali']) }}"><span class="ic">@include('partials.icon', ['name' => 'loan'])</span>Kembali</a>
                @elseif (! $item->isConsumable())
                    <a href="{{ route('items.show', [$item, 'aksi' => 'pinjam']) }}"><span class="ic">@include('partials.icon', ['name' => 'loan'])</span>Pinjamkan</a>
                @else
                    <a href="{{ route('items.show', [$item, 'aksi' => 'koreksi']) }}"><span class="ic">@include('partials.icon', ['name' => 'adjust'])</span>Koreksi</a>
                @endif
                <a href="{{ route('items.show', [$item, 'aksi' => 'kondisi']) }}"><span class="ic">@include('partials.icon', ['name' => 'wrench'])</span>Kondisi</a>
                <a href="{{ route('items.show', $item) }}"><span class="ic">@include('partials.icon', ['name' => 'chev'])</span>Detail</a>
            </div>
        </form>
    </dialog>
@endif
@endsection
