@extends('layouts.app', ['title' => 'Catat mutasi', 'back' => route('movements.index'), 'formPage' => true])

@php
    use App\Enums\MovementType as T;
    $current = T::tryFrom(old('type', $type->value)) ?? $type;
    $picked = old('item') ? \App\Models\Item::with('location')->where('code', old('item'))->first() : $item;
    // Field mana yang tampil untuk tiap jenis (dibaca JS lewat data-for).
    $for = fn (T ...$t) => implode(' ', array_map(fn ($x) => $x->value, $t));
@endphp

@section('content')
<form method="post" action="{{ route('movements.store-form') }}" enctype="multipart/form-data" class="stack" style="gap:18px" data-movement-form>
    @csrf

    <div class="field">
        <span class="lbl">Jenis</span>
        <div class="chips wrap">
            @foreach ($types as $t)
                <label class="chip"><input type="radio" name="type" value="{{ $t->value }}" @checked($current === $t)>@include('partials.icon', ['name' => $t->icon(), 'size' => 16]) {{ $t->label() === 'Dipinjam' ? 'Pinjam' : ($t->label() === 'Dikembalikan' ? 'Kembali' : $t->label()) }}</label>
            @endforeach
        </div>
    </div>

    <div class="field">
        <span class="lbl">Barang</span>
        <input type="hidden" name="item" id="item-code" value="{{ $picked?->code }}">
        <div class="picked card on-white" @unless($picked) hidden @endunless @if($picked) data-item="{{ json_encode(\App\Http\Controllers\ItemController::pickPayload($picked)) }}" @endif>
            <div class="row">
                <span class="media thumb">@include('partials.icon', ['name' => 'box'])</span>
                <div class="grow">
                    <div class="bold ellipsis" data-p="label">{{ $picked?->fullName() }}</div>
                    <div class="small muted ellipsis"><span data-p="meta">{{ $picked ? $picked->code.' · '.$picked->location->name : '' }}</span></div>
                </div>
                <div class="li v" style="padding:0"><b data-p="stock">{{ $picked?->stock }}</b><small data-p="unit">{{ $picked?->unit }}</small></div>
            </div>
            <div id="pick-warn" class="banner warn" style="margin-top:12px" hidden></div>
            <button type="button" class="btn sm soft" data-unpick style="margin-top:12px">Ganti barang</button>
        </div>
        <div class="picker" @if($picked) hidden @endif>
            <div class="row">
                <div class="suggest-wrap grow">
                    <label class="search">
                        @include('partials.icon', ['name' => 'search', 'size' => 20])
                        <input id="item-search" placeholder="Cari nama, kode, barcode" autocomplete="off" data-suggest="{{ route('items.suggest') }}" data-pick aria-label="Cari barang">
                    </label>
                    <div class="suggest" hidden role="listbox"></div>
                </div>
                <button type="button" class="circle-btn dark" style="width:54px;height:54px" data-open="sheet-pick-scan" aria-label="Scan barang">@include('partials.icon', ['name' => 'scan', 'size' => 22])</button>
            </div>
        </div>
        @error('item') <span class="error">{{ $message }}</span> @enderror
    </div>

    <div class="field" data-for="{{ $for(T::Masuk, T::Keluar, T::Koreksi) }}">
        <label for="qty" data-label-koreksi="Jumlah sebenarnya">Jumlah</label>
        @include('partials.stepper', ['name' => 'qty', 'value' => old('qty', $qty), 'min' => 0])
        @error('qty') <span class="error">{{ $message }}</span> @enderror
    </div>

    <div class="grid-2" data-for="{{ $for(T::Masuk) }}">
        <div class="field"><label for="unit_price">Harga / satuan</label><div class="money"><span>Rp</span><input class="input" type="number" inputmode="numeric" min="0" step="1" id="unit_price" name="unit_price" value="{{ old('unit_price') }}" placeholder="0"></div></div>
        <div class="field"><label for="expires_at">Kedaluwarsa</label><input class="input" type="date" id="expires_at" name="expires_at" value="{{ old('expires_at') }}"></div>
    </div>

    <div class="field" data-for="{{ $for(T::Keluar, T::Pindah, T::Pinjam) }}">
        <label for="to_location_id" data-label-keluar="Untuk ruangan" data-label-pindah="Pindah ke" data-label-pinjam="Dipinjam ke">Ruangan</label>
        <select class="input" id="to_location_id" name="to_location_id">
            <option value="">Pilih ruangan</option>
            @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('to_location_id') == $l->id)>{{ $l->name }}</option>@endforeach
        </select>
        @error('to_location_id') <span class="error">{{ $message }}</span> @enderror
    </div>

    <div class="field" data-for="{{ $for(T::Keluar, T::Pindah, T::Pinjam, T::Kembali) }}">
        <label for="handler" data-label-keluar="Diterima oleh" data-label-pindah="Dibawa oleh" data-label-pinjam="Nama peminjam" data-label-kembali="Dikembalikan oleh">Nama</label>
        <input class="input" id="handler" name="handler" maxlength="80" value="{{ old('handler') }}">
        @error('handler') <span class="error">{{ $message }}</span> @enderror
    </div>

    <div class="field" data-for="{{ $for(T::Pinjam) }}">
        <label for="due_at">Kembali paling lambat</label>
        <input class="input" type="date" id="due_at" name="due_at" min="{{ today()->toDateString() }}" value="{{ old('due_at', today()->addDays(3)->toDateString()) }}">
    </div>

    <div class="field" data-for="{{ $for(T::Kondisi) }}">
        <span class="lbl">Kondisi</span>
        <div class="chips wrap">
            @foreach ($conditions as $c)
                <label class="chip"><input type="radio" name="condition" value="{{ $c->value }}" @checked(old('condition') === $c->value)> {{ $c->label() }}</label>
            @endforeach
        </div>
        @error('condition') <span class="error">{{ $message }}</span> @enderror
    </div>

    <div class="field">
        <label for="note" data-label-koreksi="Alasan koreksi">Catatan <span class="opt">· opsional</span></label>
        <input class="input" id="note" name="note" maxlength="255" value="{{ old('note') }}">
        @error('note') <span class="error">{{ $message }}</span> @enderror
    </div>

    <div data-for="{{ $for(T::Masuk, T::Keluar, T::Pinjam, T::Kondisi) }}">@include('partials.photo-attach')</div>

    <dialog class="sheet" id="sheet-pick-scan" aria-label="Scan barang" data-scan-into="item-search" data-scan-lookup="{{ route('scan.lookup') }}">
        <div class="sheet-handle"></div>
        <div class="sheet-body">
            <div class="sheet-head"><h3>Scan label / barcode</h3><button type="button" class="circle-btn" data-close aria-label="Tutup">@include('partials.icon', ['name' => 'close', 'size' => 18])</button></div>
            @include('partials.scanner')
        </div>
    </dialog>

    <div class="sticky-submit">
        <div class="btn-row">
            <button class="btn" type="submit" name="again" value="1">Simpan & catat lagi</button>
            <button class="btn dark" type="submit">Simpan</button>
        </div>
    </div>
</form>
@endsection
