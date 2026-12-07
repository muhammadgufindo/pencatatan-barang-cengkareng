@php
    $creating = ! $item->exists;
    $variantOf ??= null;
@endphp
@extends('layouts.app', [
    'title' => $creating ? ($variantOf ? 'Varian baru' : 'Barang baru') : 'Ubah barang',
    'back' => $creating ? ($variantOf ? route('items.show', $variantOf) : route('items.index')) : route('items.show', $item),
])

@section('content')
<form method="post" action="{{ $creating ? route('items.store') : route('items.update', $item) }}" enctype="multipart/form-data" class="stack" style="gap:18px">
    @csrf
    @unless ($creating) @method('put') @endunless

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
        <label for="name">Nama</label>
        <input class="input @error('name') invalid @enderror" id="name" name="name" value="{{ old('name', $item->name) }}" placeholder="Kursi roda" list="item-names" autocomplete="off" required maxlength="120" enterkeyhint="next">
        <datalist id="item-names">
            @foreach (\App\Models\Item::query()->distinct()->orderBy('name')->limit(300)->pluck('name') as $n)<option value="{{ $n }}">@endforeach
        </datalist>
        @error('name') <span class="error">{{ $message }}</span> @enderror
    </div>

    <div class="grid-2">
        <div class="field">
            <label for="size">Ukuran <span class="opt">· opsional</span></label>
            <input class="input" id="size" name="size" value="{{ old('size', $item->size) }}" placeholder="M" maxlength="40">
        </div>
        <div class="field">
            <label for="brand_model">Merek <span class="opt">· opsional</span></label>
            <input class="input" id="brand_model" name="brand_model" value="{{ old('brand_model', $item->brand_model) }}" placeholder="GEA" maxlength="80">
        </div>
    </div>

    <div class="field">
        <span class="lbl">Jenis</span>
        <div class="segmented">
            @foreach ($types as $type)
                <label><input type="radio" name="type" value="{{ $type->value }}" data-type-toggle @checked(old('type', $item->type?->value) === $type->value)>{{ $type === \App\Enums\ItemType::Aset ? 'Aset' : 'Habis pakai' }}</label>
            @endforeach
        </div>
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
            <label for="stock">Jumlah</label>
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

    @if ($creating)
        <div class="field">
            <span class="lbl">Kondisi</span>
            <div class="chips wrap">
                @foreach ($conditions as $c)
                    <label class="chip"><input type="radio" name="condition" value="{{ $c->value }}" @checked(old('condition', $item->condition?->value) === $c->value)> {{ $c->label() }}</label>
                @endforeach
            </div>
        </div>
    @endif

    <details class="more" @if(old('notes', $item->notes)) open @endif>
        <summary>@include('partials.icon', ['name' => 'plus', 'size' => 16]) Catatan</summary>
        <textarea class="input" name="notes" maxlength="1000" placeholder="No. seri, garansi…" style="margin-top:10px">{{ old('notes', $item->notes) }}</textarea>
    </details>

    <div class="sticky-submit">
        @if ($creating)
            <button class="btn dark block" type="submit">Simpan</button>
            <button class="btn block" type="submit" name="again" value="1">@include('partials.icon', ['name' => 'camera', 'size' => 18]) Simpan & foto lagi</button>
        @else
            <button class="btn dark block" type="submit">Simpan</button>
        @endif
    </div>
</form>
@endsection
