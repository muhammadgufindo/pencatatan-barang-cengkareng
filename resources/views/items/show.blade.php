@extends('layouts.app', ['title' => $item->code, 'back' => url()->previous() !== url()->current() ? url()->previous() : route('items.index')])

@section('actions')
    <a href="{{ route('items.edit', $item) }}" class="circle-btn" aria-label="Ubah">@include('partials.icon', ['name' => 'edit', 'size' => 18])</a>
@endsection

@php
    $openSheet = $errors->any() ? old('type') : null;
    $shareText = "{$item->fullName()} ({$item->code}) — {$item->stock} {$item->unit} di {$item->location->name}";
    $close = '<button type="button" class="circle-btn" data-close aria-label="Tutup">'.\App\Support\Icon::svg('close', 18).'</button>';
    $auto = fn (string $type) => $openSheet === $type ? 'data-autoshow' : '';
@endphp

@section('content')
@include('partials.media', ['item' => $item, 'class' => 'hero-media', 'pill' => true, 'iconSize' => 88, 'iconStroke' => 1])

<div class="stack" style="gap:8px">
    <h2 class="title-xl">{{ $item->name }}</h2>
    @if ($item->variantLabel()) <div class="muted">{{ $item->variantLabel() }}</div> @endif
    <div class="row wrap" style="gap:8px">
        <a href="{{ route('locations.show', $item->location) }}" class="where">@include('partials.icon', ['name' => 'pin', 'size' => 16]){{ $item->location->name }}</a>
        <span class="pill plain">{{ $item->category->name }}</span>
        <span class="pill {{ $item->condition->tone() }}">{{ $item->condition->label() }}</span>
    </div>
</div>

@if ($item->isOnLoan())
    <div class="banner {{ $item->isLoanOverdue() ? 'bad' : 'info' }}">
        @include('partials.icon', ['name' => 'loan', 'size' => 20])
        <span class="grow">{{ $item->loan_borrower }}
            <span class="s" style="display:block">
                @if ($item->isLoanOverdue()) Telat {{ (int) $item->loan_due_at->diffInDays(today()) }} hari
                @elseif ($item->loan_due_at) Kembali {{ $item->loan_due_at->translatedFormat('j M') }}
                @else Sejak {{ $item->loaned_at->translatedFormat('j M') }} @endif
            </span>
        </span>
        <button class="btn sm dark" data-open="sheet-kembali">Kembali</button>
    </div>
@endif

<div class="card">
    <div class="qty-card">
        <div>
            <div class="small muted">Jumlah</div>
            <div style="margin-top:8px"><span class="num" style="font-size:64px">{{ number_format($item->stock, 0, ',', '.') }}</span><span class="unit">{{ $item->unit }}</span></div>
        </div>
        @if ($item->isConsumable() && $item->min_stock)
            <span class="pill {{ $item->isLow() ? 'warn' : 'ok' }}">min {{ $item->min_stock }}</span>
        @endif
    </div>
    <div class="qty-btns">
        <button class="btn line" data-open="sheet-keluar" @disabled($item->stock === 0)>@include('partials.icon', ['name' => 'out', 'size' => 18]) Keluar</button>
        <button class="btn dark" data-open="sheet-masuk">@include('partials.icon', ['name' => 'in', 'size' => 18]) Masuk</button>
    </div>
</div>

<div class="card actions">
    <button data-open="sheet-pindah"><span class="ic">@include('partials.icon', ['name' => 'truck'])</span>Pindah</button>
    @if ($item->isOnLoan())
        <button data-open="sheet-kembali"><span class="ic">@include('partials.icon', ['name' => 'return'])</span>Kembali</button>
    @else
        <button data-open="sheet-pinjam"><span class="ic">@include('partials.icon', ['name' => 'loan'])</span>Pinjamkan</button>
    @endif
    <button data-open="sheet-kondisi"><span class="ic">@include('partials.icon', ['name' => 'wrench'])</span>Kondisi</button>
    <a href="{{ route('labels.show', $item) }}"><span class="ic">@include('partials.icon', ['name' => 'qr'])</span>Label</a>
    <a href="{{ route('items.create', ['dari' => $item->code]) }}"><span class="ic">@include('partials.icon', ['name' => 'layers'])</span>Varian</a>
    <a href="{{ route('opname.create', $item->location) }}"><span class="ic">@include('partials.icon', ['name' => 'check-list'])</span>Cek ruang</a>
    <a href="https://wa.me/?text={{ rawurlencode($shareText.' '.route('items.show', $item)) }}" target="_blank" rel="noopener" data-share="{{ $shareText }}" data-share-title="{{ $item->code }}" data-share-url="{{ route('items.show', $item) }}"><span class="ic">@include('partials.icon', ['name' => 'share'])</span>Bagikan</a>
    <a href="#riwayat"><span class="ic">@include('partials.icon', ['name' => 'history'])</span>Riwayat</a>
</div>

@if ($variants->isNotEmpty())
<section>
    <div class="sec"><h2>Varian lain</h2><a href="{{ route('items.create', ['dari' => $item->code]) }}">Tambah</a></div>
    <div class="card flush list">
        @foreach ($variants as $v) @include('partials.item-li', ['item' => $v, 'sub' => collect([$v->variantLabel(), $v->location->name])->filter()->implode(' · ')]) @endforeach
    </div>
</section>
@endif

<section>
    <div class="sec"><h2>Jejak lokasi</h2><span>{{ $journey->count() }}×</span></div>
    <div class="card">
        <div class="track">
            @foreach ($journey->reverse()->values() as $i => $j)
                @php
                    $place = $j->toLocation ?? $j->fromLocation;
                @endphp
                <div class="stop {{ $i === 0 ? 'now' : '' }}">
                    <span class="dot"></span>
                    <div style="min-width:0">
                        <div class="t">{{ $place?->name ?? '?' }}</div>
                        <div class="s">{{ $j->type->label() }}{{ $j->handler ? ' · '.$j->handler : '' }}</div>
                    </div>
                    <span class="d">{{ $j->created_at->translatedFormat('j M y') }}</span>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section id="riwayat">
    <div class="sec"><h2>Riwayat</h2></div>
    <div class="card" style="padding:6px 16px">
        <div class="feed">
            @foreach ($movements as $m) @include('partials.movement-row') @endforeach
        </div>
    </div>
</section>

@if ($item->notes)
    <div class="card"><div class="small muted" style="margin-bottom:4px">Catatan</div><p style="white-space:pre-line">{{ $item->notes }}</p></div>
@endif

@can('admin')
    <form method="post" action="{{ route('items.destroy', $item) }}" data-confirm="Hapus {{ $item->fullName() }}?">
        @csrf @method('delete')
        <button class="btn ghost block">@include('partials.icon', ['name' => 'trash', 'size' => 18]) Hapus barang</button>
    </form>
@endcan

{{-- ================= Bottom sheets ================= --}}
@foreach (['masuk' => 'Barang masuk', 'keluar' => 'Barang keluar'] as $type => $heading)
<dialog class="sheet" id="sheet-{{ $type }}" {!! $auto($type) !!} aria-label="{{ $heading }}">
    <div class="sheet-handle"></div>
    <form method="post" action="{{ route('movements.store', $item) }}" enctype="multipart/form-data" class="sheet-body">
        @csrf <input type="hidden" name="type" value="{{ $type }}">
        <div class="sheet-head"><h3>{{ $heading }}</h3>{!! $close !!}</div>
        <div class="field">
            @include('partials.stepper', ['name' => 'qty', 'id' => 'qty-'.$type, 'value' => old('type') === $type ? old('qty', 1) : 1, 'min' => 1, 'max' => $type === 'keluar' ? $item->stock : null, 'attrs' => 'autofocus aria-label="Jumlah"'])
            <span class="small muted center">{{ $item->unit }}{{ $type === 'keluar' ? ' · tersedia '.$item->stock : '' }}</span>
            @if (old('type') === $type) @error('qty') <span class="error center">{{ $message }}</span> @enderror @endif
        </div>
        @if ($type === 'keluar')
            <select class="input" name="to_location_id" aria-label="Untuk ruangan">
                <option value="">Untuk ruangan…</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('to_location_id') == $l->id)>{{ $l->name }}</option>@endforeach
            </select>
            <input class="input" name="handler" maxlength="80" placeholder="Diterima oleh" value="{{ old('handler') }}" aria-label="Diterima oleh">
        @endif
        <input class="input" name="note" maxlength="255" placeholder="Catatan" value="{{ old('type') === $type ? old('note') : '' }}" aria-label="Catatan">
        <label class="btn sm soft file-btn">@include('partials.icon', ['name' => 'camera', 'size' => 16]) Foto bukti<input type="file" name="photo" accept="image/*" capture="environment" data-compress></label>
        <button class="btn dark block">Simpan</button>
    </form>
</dialog>
@endforeach

<dialog class="sheet" id="sheet-pindah" {!! $auto('pindah') !!} aria-label="Pindah ruangan">
    <div class="sheet-handle"></div>
    <form method="post" action="{{ route('movements.store', $item) }}" class="sheet-body">
        @csrf <input type="hidden" name="type" value="pindah">
        <div class="sheet-head"><h3>Pindah ruangan</h3>{!! $close !!}</div>
        <select class="input" name="to_location_id" required aria-label="Pindah ke">
            <option value="" disabled selected>Pindah ke…</option>
            @foreach ($locations->where('id', '!=', $item->location_id) as $l)<option value="{{ $l->id }}" @selected(old('to_location_id') == $l->id)>{{ $l->name }}</option>@endforeach
        </select>
        @if (old('type') === 'pindah') @error('to_location_id') <span class="error">{{ $message }}</span> @enderror @endif
        <input class="input" name="handler" maxlength="80" placeholder="Dibawa oleh" aria-label="Dibawa oleh">
        <input class="input" name="note" maxlength="255" placeholder="Alasan" aria-label="Alasan">
        <button class="btn dark block">Pindahkan</button>
    </form>
</dialog>

<dialog class="sheet" id="sheet-pinjam" {!! $auto('pinjam') !!} aria-label="Pinjamkan">
    <div class="sheet-handle"></div>
    <form method="post" action="{{ route('movements.store', $item) }}" enctype="multipart/form-data" class="sheet-body">
        @csrf <input type="hidden" name="type" value="pinjam">
        <div class="sheet-head"><h3>Pinjamkan</h3>{!! $close !!}</div>
        <select class="input" name="to_location_id" required aria-label="Ke ruangan">
            <option value="" disabled selected>Ke ruangan…</option>
            @foreach ($locations->where('id', '!=', $item->location_id) as $l)<option value="{{ $l->id }}" @selected(old('to_location_id') == $l->id)>{{ $l->name }}</option>@endforeach
        </select>
        @if (old('type') === 'pinjam') @error('to_location_id') <span class="error">{{ $message }}</span> @enderror @endif
        <input class="input" name="handler" maxlength="80" placeholder="Nama peminjam" value="{{ old('handler') }}" required aria-label="Nama peminjam">
        @if (old('type') === 'pinjam') @error('handler') <span class="error">{{ $message }}</span> @enderror @endif
        <div class="field">
            <label for="due-pinjam" class="small muted">Kembali paling lambat</label>
            <input class="input" type="date" id="due-pinjam" name="due_at" min="{{ today()->toDateString() }}" value="{{ old('due_at', today()->addDays(3)->toDateString()) }}">
        </div>
        <label class="btn sm soft file-btn">@include('partials.icon', ['name' => 'camera', 'size' => 16]) Foto serah terima<input type="file" name="photo" accept="image/*" capture="environment" data-compress></label>
        <button class="btn dark block">Simpan</button>
    </form>
</dialog>

@if ($item->isOnLoan())
<dialog class="sheet" id="sheet-kembali" {!! $auto('kembali') !!} aria-label="Dikembalikan">
    <div class="sheet-handle"></div>
    <form method="post" action="{{ route('movements.store', $item) }}" class="sheet-body">
        @csrf <input type="hidden" name="type" value="kembali">
        <div class="sheet-head"><h3>Kembali ke {{ $item->loanHome?->name ?? $item->location->name }}</h3>{!! $close !!}</div>
        <input class="input" name="handler" maxlength="80" placeholder="Dikembalikan oleh" aria-label="Dikembalikan oleh">
        <input class="input" name="note" maxlength="255" placeholder="Catatan" aria-label="Catatan">
        <button class="btn dark block">Sudah kembali</button>
    </form>
</dialog>
@endif

<dialog class="sheet" id="sheet-kondisi" {!! $auto('kondisi') !!} aria-label="Kondisi barang">
    <div class="sheet-handle"></div>
    <form method="post" action="{{ route('movements.store', $item) }}" enctype="multipart/form-data" class="sheet-body">
        @csrf <input type="hidden" name="type" value="kondisi">
        <div class="sheet-head"><h3>Kondisi</h3>{!! $close !!}</div>
        <div class="chips wrap">
            @foreach ($conditions as $c)
                <label class="chip"><input type="radio" name="condition" value="{{ $c->value }}" @checked($item->condition === $c) required> {{ $c->label() }}</label>
            @endforeach
        </div>
        <input class="input" name="note" maxlength="255" placeholder="Apa yang terjadi?" aria-label="Catatan">
        <label class="btn sm soft file-btn">@include('partials.icon', ['name' => 'camera', 'size' => 16]) Foto<input type="file" name="photo" accept="image/*" capture="environment" data-compress></label>
        <button class="btn dark block">Simpan</button>
    </form>
</dialog>
@endsection
