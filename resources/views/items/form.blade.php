@php
    $creating = ! $item->exists;
    $variantOf ??= null;
@endphp
@extends('layouts.app', [
    'title' => $creating ? ($variantOf ? 'Tambah varian' : 'Jepret barang') : 'Ubah barang',
    'back' => $creating ? ($variantOf ? route('items.show', $variantOf) : route('items.index')) : route('items.show', $item),
])

@section('content')
<form method="post" action="{{ $creating ? route('items.store') : route('items.update', $item) }}" enctype="multipart/form-data" class="stack" style="gap:18px">
    @csrf
    @unless ($creating) @method('put') @endunless

    @if ($variantOf)
        <div class="notice info"><span class="emo">🧩</span><span>Data disalin dari <b>{{ $variantOf->fullName() }}</b>. Tinggal isi ukuran/model yang beda, jumlahnya, lalu simpan.</span></div>
    @endif

    <label class="photo-pick {{ $item->photo_path ? 'has-photo' : '' }}">
        @if ($item->photo_path)<img src="{{ route('photo', $item->photo_path) }}" alt="Foto barang">@endif
        <span class="ph-ico">@include('partials.icon', ['name' => 'camera', 'size' => 34])</span>
        <span class="bold" style="color:var(--ink)">Ketuk untuk foto barang</span>
        <span class="small">Kamera HP langsung terbuka</span>
        <span class="retake" @unless($item->photo_path) hidden @endunless>📷 Ganti foto</span>
        <input id="photo-input" type="file" name="photo" accept="image/*" capture="environment" data-compress>
    </label>
    @error('photo') <span class="error">{{ $message }}</span> @enderror

    <div class="field">
        <label for="name">Nama barang</label>
        <input class="input @error('name') invalid @enderror" id="name" name="name" value="{{ old('name', $item->name) }}" placeholder="mis. Kursi roda, Tisu gulung" list="item-names" autocomplete="off" required maxlength="120" enterkeyhint="next">
        <datalist id="item-names">
            @foreach (\App\Models\Item::query()->distinct()->orderBy('name')->limit(300)->pluck('name') as $n)<option value="{{ $n }}">@endforeach
        </datalist>
        @error('name') <span class="error">{{ $message }}</span> @enderror
    </div>

    <div class="grid-2">
        <div class="field">
            <label for="size">Ukuran <span class="hint">(opsional)</span></label>
            <input class="input" id="size" name="size" value="{{ old('size', $item->size) }}" placeholder="S, M, 120×60, 19 L" maxlength="40">
        </div>
        <div class="field">
            <label for="brand_model">Merek / model <span class="hint">(opsional)</span></label>
            <input class="input" id="brand_model" name="brand_model" value="{{ old('brand_model', $item->brand_model) }}" placeholder="mis. GEA FS809" maxlength="80">
        </div>
    </div>

    <div class="field">
        <span class="label">Jenis</span>
        <div class="segmented">
            @foreach ($types as $type)
                <label>
                    <input type="radio" name="type" value="{{ $type->value }}" data-type-toggle @checked(old('type', $item->type?->value) === $type->value)>
                    <strong>{{ $type->label() }}</strong><span>{{ $type->hint() }}</span>
                </label>
            @endforeach
        </div>
    </div>

    <div class="field">
        <span class="label">Kategori</span>
        <div class="chips wrap">
            @foreach ($categories as $c)
                <label class="chip"><input type="radio" name="category_id" value="{{ $c->id }}" @checked(old('category_id', $item->category_id) == $c->id) required> {{ $c->icon }} {{ $c->name }}</label>
            @endforeach
        </div>
        @error('category_id') <span class="error">{{ $message }}</span> @enderror
    </div>

    @if ($creating)
        <div class="field">
            <label for="location_id">Ada di ruangan</label>
            <select class="input @error('location_id') invalid @enderror" id="location_id" name="location_id" required>
                <option value="" disabled @selected(! old('location_id', $item->location_id))>Pilih ruangan…</option>
                @foreach ($locations as $l)
                    <option value="{{ $l->id }}" @selected(old('location_id', $item->location_id) == $l->id)>{{ $l->name }}{{ $l->area ? ' — '.$l->area : '' }}</option>
                @endforeach
            </select>
            @error('location_id') <span class="error">{{ $message }}</span> @enderror
        </div>

        <div class="field">
            <label for="stock">Jumlah sekarang</label>
            @include('partials.stepper', ['name' => 'stock', 'value' => old('stock', $item->stock)])
            @error('stock') <span class="error">{{ $message }}</span> @enderror
        </div>
    @endif

    <div class="field">
        <span class="label">Satuan</span>
        <div class="chips wrap">
            @foreach (collect($units)->push($item->unit)->unique() as $u)
                <label class="chip"><input type="radio" name="unit" value="{{ $u }}" @checked(old('unit', $item->unit) === $u)> {{ $u }}</label>
            @endforeach
        </div>
    </div>

    <div class="field" data-only-type="habis_pakai">
        <label for="min_stock">Ingatkan kalau sisa</label>
        @include('partials.stepper', ['name' => 'min_stock', 'value' => old('min_stock', $item->min_stock ?? 0), 'required' => false])
        <span class="hint">Barang otomatis masuk daftar belanja kalau stok sampai angka ini.</span>
    </div>

    @if ($creating)
        <div class="field">
            <span class="label">Kondisi</span>
            <div class="chips wrap">
                @foreach ($conditions as $c)
                    <label class="chip"><input type="radio" name="condition" value="{{ $c->value }}" @checked(old('condition', $item->condition?->value) === $c->value)> {{ $c->label() }}</label>
                @endforeach
            </div>
        </div>
    @endif

    <details class="more" @if(old('notes', $item->notes)) open @endif>
        <summary>Catatan (opsional)</summary>
        <textarea class="input" name="notes" maxlength="1000" placeholder="mis. nomor seri, tanggal beli, garansi">{{ old('notes', $item->notes) }}</textarea>
    </details>

    <div class="sticky-submit">
        <button class="btn primary block" type="submit">💾 Simpan</button>
        @if ($creating)
            <button class="btn soft block" type="submit" name="again" value="1">Simpan & jepret lagi</button>
        @endif
    </div>
</form>
@endsection
