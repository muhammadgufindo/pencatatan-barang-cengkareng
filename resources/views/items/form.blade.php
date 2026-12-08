@php
    $creating = ! $item->exists;
    $variantOf ??= null;
@endphp
@extends('layouts.app', [
    'title' => $creating ? ($variantOf ? 'Varian baru' : 'Barang baru') : 'Ubah barang',
    'back' => $creating ? ($variantOf ? route('items.show', $variantOf) : route('items.index')) : route('items.show', $item),
    'formPage' => true,
])

@section('content')
<form method="post" action="{{ $creating ? route('items.store') : route('items.update', $item) }}" enctype="multipart/form-data" class="stack" style="gap:18px">
    @csrf
    @unless ($creating) @method('put') @endunless

    @unless ($creating)
        <div class="banner info">@include('partials.icon', ['name' => 'mutasi', 'size' => 20])<span>Stok, ruangan & kondisi diubah lewat <b>Mutasi</b></span></div>
    @endunless

    @if ($variantOf)
        <div class="banner info">@include('partials.icon', ['name' => 'layers', 'size' => 20])<span>Salinan dari {{ $variantOf->fullName() }}</span></div>
    @endif

    <label class="photo-pick {{ $item->photo_path ? 'has-photo' : '' }}">
        @if ($item->photo_path)<img src="{{ route('photo', $item->photo_path) }}" alt="Foto barang">@endif
        <span class="shutter">@include('partials.icon', ['name' => 'camera', 'size' => 30])</span>
        <span>Foto barang</span>
        <span class="retake" @unless($item->photo_path) hidden @endunless>@include('partials.icon', ['name' => 'camera', 'size' => 16]) Ganti</span>
        <input id="photo-input" type="file" name="photo" accept="image/*" capture="environment" data-compress>
    </label>
    @error('photo') <span class="error">{{ $message }}</span> @enderror

    <div class="field">
        <span class="lbl">Barang ini…</span>
        <div class="segmented">
            @foreach ($types as $type)
                <label><input type="radio" name="type" value="{{ $type->value }}" data-type-toggle @checked(old('type', $item->type?->value) === $type->value)>{{ $type === \App\Enums\ItemType::Aset ? 'Dipakai terus (aset)' : 'Habis dipakai' }}</label>
            @endforeach
        </div>
    </div>


    <div class="field">
        <label for="name">Nama</label>
        <div class="suggest-wrap">
            <input class="input @error('name') invalid @enderror" id="name" name="name" value="{{ old('name', $item->name) }}" placeholder="mis. Kursi roda, Tisu gulung" autocomplete="off" required maxlength="120" enterkeyhint="next" data-suggest="{{ route('items.suggest') }}" @if($item->exists) data-except="{{ $item->id }}" @endif>
            <div class="suggest" hidden role="listbox"></div>
        </div>
        @error('name') <span class="error">{{ $message }}</span> @enderror
    </div>

    <div class="field">
        <span class="lbl">Kategori</span>
        <div class="chips wrap">
            @foreach ($categories as $c)
                <label class="chip"><input type="radio" name="category_id" value="{{ $c->id }}" @checked(old('category_id', $item->category_id) == $c->id) required>@include('partials.icon', ['name' => $c->icon, 'size' => 18]) {{ $c->name }}</label>
            @endforeach
        </div>
        @error('category_id') <span class="error">{{ $message }}</span> @enderror
    </div>

    @if ($creating)
        <div class="field">
            <label for="location_id">Ruangan</label>
            <select class="input @error('location_id') invalid @enderror" id="location_id" name="location_id" required>
                <option value="" disabled @selected(! old('location_id', $item->location_id))>Pilih ruangan</option>
                @foreach ($locations as $l)
                    <option value="{{ $l->id }}" @selected(old('location_id', $item->location_id) == $l->id)>{{ $l->name }}</option>
                @endforeach
            </select>
            @error('location_id') <span class="error">{{ $message }}</span> @enderror
        </div>

        <div class="field">
            <label for="stock">Jumlah awal</label>
            @include('partials.stepper', ['name' => 'stock', 'value' => old('stock', $item->stock)])
            @error('stock') <span class="error">{{ $message }}</span> @enderror
        </div>
    @endif

    <div class="field">
        <span class="lbl">Satuan</span>
        <div class="chips wrap">
            @foreach (collect($units)->push($item->unit)->unique() as $u)
                <label class="chip"><input type="radio" name="unit" value="{{ $u }}" @checked(old('unit', $item->unit) === $u)> {{ $u }}</label>
            @endforeach
        </div>
    </div>

    <div class="field" data-only-type="habis_pakai">
        <label for="min_stock">Batas minimum</label>
        @include('partials.stepper', ['name' => 'min_stock', 'value' => old('min_stock', $item->min_stock ?? 0), 'required' => false])
    </div>

    @php
        $hasExtra = $variantOf || $errors->hasAny(['size', 'brand_model', 'barcode', 'unit_price', 'expires_at', 'notes'])
            || collect(['size', 'brand_model', 'barcode', 'unit_price', 'expires_at', 'notes'])->contains(fn ($f) => filled(old($f, $item->{$f})));
    @endphp
    {{-- Isian opsional dilipat supaya form harian cukup: foto, jenis, nama, kategori, ruangan, jumlah. --}}
    <details class="more" @if($hasExtra) open @endif>
        <summary>@include('partials.icon', ['name' => 'plus', 'size' => 16]) Ukuran, merek, barcode, harga</summary>
        <div class="stack" style="gap:18px;margin-top:14px">
            <div class="grid-2">
                <div class="field">
                    <label for="size">Ukuran</label>
                    <input class="input" id="size" name="size" value="{{ old('size', $item->size) }}" placeholder="mis. M, 1 L" maxlength="40" @if($variantOf) autofocus @endif>
                </div>
                <div class="field">
                    <label for="brand_model">Merek</label>
                    <input class="input" id="brand_model" name="brand_model" value="{{ old('brand_model', $item->brand_model) }}" placeholder="mis. GEA" maxlength="80">
                </div>
            </div>

            <div class="field">
                <label for="barcode">Barcode kemasan</label>
                <div class="row">
                    <input class="input grow code" id="barcode" name="barcode" value="{{ old('barcode', $item->barcode) }}" placeholder="Scan atau ketik angka di bungkus" maxlength="64" inputmode="numeric" style="font-size:16px">
                    <button type="button" class="circle-btn dark" style="width:54px;height:54px" data-open="sheet-barcode" aria-label="Scan barcode">@include('partials.icon', ['name' => 'scan', 'size' => 22])</button>
                </div>
            </div>

            <div class="grid-2">
                <div class="field">
                    <label for="unit_price">Harga / satuan</label>
                    <div class="money"><span>Rp</span><input class="input @error('unit_price') invalid @enderror" type="number" inputmode="numeric" min="0" step="1" id="unit_price" name="unit_price" value="{{ old('unit_price', $item->unit_price !== null ? (int) $item->unit_price : '') }}" placeholder="0"></div>
                </div>
                <div class="field" data-only-type="habis_pakai">
                    <label for="expires_at">Kedaluwarsa</label>
                    <input class="input @error('expires_at') invalid @enderror" type="date" id="expires_at" name="expires_at" value="{{ old('expires_at', $item->expires_at?->toDateString()) }}">
                </div>
            </div>
            @error('unit_price') <span class="error">{{ $message }}</span> @enderror

            <div class="field">
                <label for="notes">Catatan</label>
                <textarea class="input" id="notes" name="notes" maxlength="1000" placeholder="No. seri, garansi…">{{ old('notes', $item->notes) }}</textarea>
            </div>
        </div>
    </details>

    <dialog class="sheet" id="sheet-barcode" aria-label="Scan barcode" data-scan-into="barcode">
        <div class="sheet-handle"></div>
        <div class="sheet-body">
            <div class="sheet-head"><h3>Scan barcode</h3><button type="button" class="circle-btn" data-close aria-label="Tutup">@include('partials.icon', ['name' => 'close', 'size' => 18])</button></div>
            @include('partials.scanner', ['hint' => 'Arahkan ke barcode di kemasan'])
        </div>
    </dialog>

    <div class="sticky-submit">
        @if ($creating)
            <div class="btn-row">
                <button class="btn" type="submit" name="again" value="1">Simpan & foto lagi</button>
                <button class="btn dark" type="submit">Simpan</button>
            </div>
        @else
            <button class="btn dark block" type="submit">Simpan</button>
        @endif
    </div>
</form>
@endsection
