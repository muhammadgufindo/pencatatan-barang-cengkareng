@extends('layouts.app', ['title' => $item->code, 'back' => url()->previous() !== url()->current() ? url()->previous() : route('items.index')])

@section('actions')
    <a href="{{ route('items.edit', $item) }}" class="circle-btn" aria-label="Ubah data barang">@include('partials.icon', ['name' => 'edit', 'size' => 18])</a>
@endsection

@php
    // ?aksi=pindah dst. dari popup scan langsung membuka sheet-nya.
    $openSheet = $errors->any() ? old('type') : request('aksi');
    $shareText = "{$item->fullName()} ({$item->code}) — {$item->stock} {$item->unit} di {$item->location->name}";
    $close = '<button type="button" class="circle-btn" data-close aria-label="Tutup">'.\App\Support\Icon::svg('close', 18).'</button>';
    $auto = fn (string $type) => $openSheet === $type ? 'data-autoshow' : '';
@endphp

@section('content')
@include('partials.media', ['item' => $item, 'class' => 'hero-media', 'iconSize' => 88, 'iconStroke' => 1])

<div class="stack" style="gap:8px">
    <h2 class="title-xl">{{ $item->name }}</h2>
    @if ($item->variantLabel()) <div class="muted">{{ $item->variantLabel() }}</div> @endif
    <div class="row wrap" style="gap:8px">
        <a href="{{ route('locations.show', $item->location) }}" class="where">@include('partials.icon', ['name' => 'pin', 'size' => 16]){{ $item->location->name }}</a>
    </div>
</div>


@php
    $daysLeft = $item->daysLeft();
    $moves = max(0, $journey->count() - 1);
@endphp

{{-- Dua tab seperti profil IG: transaksi harian vs data master. --}}
<div class="tabs" role="tablist" data-tabs>
    <button type="button" role="tab" aria-selected="true" aria-controls="tab-stok" data-tab="stok">@include('partials.icon', ['name' => 'mutasi', 'size' => 18]) Stok & mutasi</button>
    <button type="button" role="tab" aria-selected="false" aria-controls="tab-data" data-tab="data">@include('partials.icon', ['name' => 'box', 'size' => 18]) Data barang</button>
</div>

<div id="tab-stok" role="tabpanel" class="stack" style="gap:22px">
<div>
{{-- Kondisi & pinjaman adalah hasil mutasi terakhir, bukan data master. --}}
@if ($item->condition->needsAttention())
    <div class="banner {{ $item->condition->tone() }}" style="margin-bottom:10px">
        @include('partials.icon', ['name' => 'wrench', 'size' => 20])
        <span class="grow">{{ $item->condition->label() }}
            <span class="s" style="display:block">Mutasi kondisi{{ $lastCondition ? ' · '.$lastCondition->created_at->translatedFormat('j M').' · '.$lastCondition->user?->firstName() : '' }}{{ $lastCondition?->note ? ' · '.$lastCondition->note : '' }}</span>
        </span>
        <button class="btn sm" data-open="sheet-kondisi">Ubah</button>
    </div>
@endif

@if ($item->isOnLoan())
    <div class="banner {{ $item->isLoanOverdue() ? 'bad' : 'info' }}" style="margin-bottom:10px">
        @include('partials.icon', ['name' => 'loan', 'size' => 20])
        <span class="grow">Dipinjam {{ $item->loan_borrower }} di {{ $item->location->name }}
            <span class="s" style="display:block">
                Sejak {{ $item->loaned_at->translatedFormat('j M') }}
                @if ($item->loan_due_at) · harus kembali ke {{ $item->loanHome?->name }} {{ $item->loan_due_at->translatedFormat('j M') }} @endif
                @if ($item->isLoanOverdue()) · <b>telat {{ (int) $item->loan_due_at->diffInDays(today()) }} hari</b> @endif
            </span>
        </span>
        <button class="btn sm dark" data-open="sheet-kembali">Kembali</button>
    </div>
@endif
<div class="card">
    <div class="qty-card">
        <div>
            <div class="small muted">Stok sekarang</div>
            <div style="margin-top:8px"><span class="num" style="font-size:64px">{{ number_format($item->stock, 0, ',', '.') }}</span><span class="unit">{{ $item->unit }}</span></div>
        </div>
        @if ($item->isConsumable() && $item->min_stock)
            <span class="pill {{ $item->isLow() ? 'warn' : 'ok' }}">min {{ $item->min_stock }}</span>
        @endif
    </div>
    <div class="facts">
        @if ($item->isConsumable())
            <div><span>Perkiraan habis</span><b class="{{ $daysLeft !== null && $daysLeft <= 7 ? 'warn' : '' }}">{{ $daysLeft === null ? '—' : ($daysLeft === 0 ? 'Hari ini' : '±'.$daysLeft.' hari') }}</b></div>
            <div><span>Pemakaian</span><b>{{ $item->dailyUsage() > 0 ? rtrim(rtrim(number_format($item->dailyUsage(), 1, ',', '.'), '0'), ',').'/hari' : '—' }}</b></div>
        @endif
        <div><span>Nilai stok</span><b>{{ $item->stockValue() !== null ? rupiah($item->stockValue()) : '—' }}</b></div>
        @if ($item->expires_at)
            <div><span>Kedaluwarsa</span><b class="{{ $item->isExpired() ? 'bad' : ($item->expiresSoon() ? 'warn' : '') }}">{{ $item->expires_at->translatedFormat('j M Y') }}</b></div>
        @endif
    </div>
    <div class="qty-btns">
        <button class="btn line" data-open="sheet-keluar" @disabled($item->stock === 0)>@include('partials.icon', ['name' => 'out', 'size' => 18]) Keluar</button>
        <button class="btn dark" data-open="sheet-masuk">@include('partials.icon', ['name' => 'in', 'size' => 18]) Masuk</button>
    </div>
    <div class="actions" style="margin-top:14px;padding-top:12px;border-top:1px solid var(--line)">
        <button data-open="sheet-pindah"><span class="ic">@include('partials.icon', ['name' => 'truck'])</span>Pindah</button>
        {{-- Pinjam hanya untuk aset; saat dipinjam, tombol Kembali ada di banner atas. --}}
        @if (! $item->isConsumable() && ! $item->isOnLoan())
            <button data-open="sheet-pinjam"><span class="ic">@include('partials.icon', ['name' => 'loan'])</span>Pinjamkan</button>
        @endif
        <button data-open="sheet-kondisi"><span class="ic">@include('partials.icon', ['name' => 'wrench'])</span>Kondisi</button>
        <button data-open="sheet-koreksi"><span class="ic">@include('partials.icon', ['name' => 'adjust'])</span>Koreksi</button>
    </div>
</div>
</div>

<section id="riwayat">
    <div class="sec"><h2>Riwayat mutasi</h2><span class="row" style="gap:14px"><a href="{{ route('items.stock-card', $item) }}">Kartu stok</a><a href="{{ route('movements.index', ['barang' => $item->code]) }}">Semua</a></span></div>
    <div class="card" style="padding:6px 16px">
        <div class="feed">
            @foreach ($movements as $m) @include('partials.movement-row') @endforeach
        </div>
    </div>
</section>

{{-- Jejak lokasi hanya berarti kalau barangnya pernah berpindah. --}}
@if ($moves > 0)
<section>
    <div class="sec"><h2>Jejak lokasi</h2><span>{{ $moves }} perpindahan</span></div>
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
@endif
</div>

<div id="tab-data" role="tabpanel" class="stack" style="gap:22px" hidden>
<div class="card">
    <div class="label-card">
        {!! str_replace('<svg ', '<svg class="qr" ', \App\Support\Qr::svg(route('items.show', $item), 224)) !!}
        <div class="stack" style="gap:8px">
            <div>
                <div class="tiny muted">Kode barang (SKU)</div>
                <div class="code">{{ $item->code }}</div>
            </div>
            <a href="{{ route('labels.show', $item) }}" class="btn sm dark">@include('partials.icon', ['name' => 'printer', 'size' => 16]) Cetak label</a>
        </div>
    </div>
    <dl class="facts" style="margin-top:14px">
        <div><dt>Jenis</dt><dd>{{ $item->isConsumable() ? 'Habis pakai' : 'Aset' }}</dd></div>
        <div><dt>Kategori</dt><dd>{{ $item->category->name }}</dd></div>
        <div><dt>Satuan</dt><dd>{{ $item->unit }}</dd></div>
        <div><dt>Harga / {{ $item->unit }}</dt><dd>{{ $item->unit_price !== null ? rupiah($item->unit_price) : '—' }}</dd></div>
        @if ($item->isConsumable())
            <div><dt>Batas minimum</dt><dd>{{ $item->min_stock ?: '—' }}</dd></div>
        @endif
        <div><dt>Barcode</dt><dd class="code" style="font-size:13px">{{ $item->barcode ?: '—' }}</dd></div>
        <div><dt>Didaftarkan</dt><dd>{{ $item->created_at->translatedFormat('j M Y') }}{{ $item->creator ? ' · '.$item->creator->firstName() : '' }}</dd></div>
    </dl>
    @if ($item->notes)
        <p class="small" style="white-space:pre-line;margin-top:12px;padding-top:12px;border-top:1px solid var(--line)">{{ $item->notes }}</p>
    @endif
    <div class="actions" style="margin-top:14px;padding-top:12px;border-top:1px solid var(--line)">
        <a href="{{ route('items.edit', $item) }}"><span class="ic">@include('partials.icon', ['name' => 'edit'])</span>Ubah data</a>
        <a href="{{ route('items.create', ['dari' => $item->code]) }}"><span class="ic">@include('partials.icon', ['name' => 'layers'])</span>Varian</a>
        <a href="{{ route('labels.show', $item) }}"><span class="ic">@include('partials.icon', ['name' => 'printer'])</span>Label</a>
        <a href="https://wa.me/?text={{ rawurlencode($shareText.' '.route('items.show', $item)) }}" target="_blank" rel="noopener" data-share="{{ $shareText }}" data-share-title="{{ $item->code }}" data-share-url="{{ route('items.show', $item) }}"><span class="ic">@include('partials.icon', ['name' => 'share'])</span>Bagikan</a>
    </div>
</div>

@if ($variants->isNotEmpty())
<section>
    <div class="sec"><h2>Varian lain</h2><a href="{{ route('items.create', ['dari' => $item->code]) }}">Tambah</a></div>
    <div class="card flush list">
        @foreach ($variants as $v) @include('partials.item-li', ['item' => $v, 'sub' => collect([$v->variantLabel(), $v->location->name])->filter()->implode(' · ')]) @endforeach
    </div>
</section>
@endif

@can('admin')
    <form method="post" action="{{ route('items.destroy', $item) }}" data-confirm="Hapus {{ $item->fullName() }}?">
        @csrf @method('delete')
        <button class="btn ghost block">@include('partials.icon', ['name' => 'trash', 'size' => 18]) Hapus barang</button>
    </form>
@endcan
</div>


{{-- ================= Bottom sheets ================= --}}
@foreach (['masuk' => 'Barang masuk', 'keluar' => 'Barang keluar'] as $type => $heading)
<dialog class="sheet" id="sheet-{{ $type }}" {!! $auto($type) !!} aria-label="{{ $heading }}">
    <div class="sheet-handle"></div>
    <form method="post" action="{{ route('movements.store', $item) }}" enctype="multipart/form-data" class="sheet-body">
        @csrf <input type="hidden" name="type" value="{{ $type }}">
        <div class="sheet-head"><h3>{{ $heading }}</h3>{!! $close !!}</div>
        <div class="field">
            <label for="qty-{{ $type }}">Jumlah ({{ $item->unit }}){!! $type === 'keluar' ? ' <span class="opt">· tersedia '.$item->stock.'</span>' : '' !!}</label>
            @include('partials.stepper', ['name' => 'qty', 'id' => 'qty-'.$type, 'value' => old('type') === $type ? old('qty', 1) : 1, 'min' => 1, 'max' => $type === 'keluar' ? $item->stock : null, 'attrs' => 'autofocus'])
            @if (old('type') === $type) @error('qty') <span class="error center">{{ $message }}</span> @enderror @endif
        </div>
        @if ($type === 'masuk')
            <div class="grid-2">
                <div class="field">
                    <label for="price-masuk">Harga per {{ $item->unit }} <span class="opt">· opsional</span></label>
                    <div class="money"><span>Rp</span><input class="input" type="number" inputmode="numeric" min="0" step="1" id="price-masuk" name="unit_price" value="{{ old('type') === 'masuk' ? old('unit_price') : ($item->unit_price !== null ? (int) $item->unit_price : '') }}" placeholder="0"></div>
                </div>
                @if ($item->isConsumable())
                    <div class="field">
                        <label for="exp-masuk">Kedaluwarsa <span class="opt">· opsional</span></label>
                        <input class="input" type="date" id="exp-masuk" name="expires_at" value="{{ old('expires_at') }}">
                    </div>
                @endif
            </div>
        @endif
        @if ($type === 'keluar')
            <select class="input" name="to_location_id" aria-label="Untuk ruangan">
                <option value="">Untuk ruangan mana? (opsional)</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('to_location_id') == $l->id)>{{ $l->name }}</option>@endforeach
            </select>
            <input class="input" name="handler" maxlength="80" placeholder="Diterima oleh (opsional)" value="{{ old('handler') }}" aria-label="Diterima oleh">
        @endif
        <input class="input" name="note" maxlength="255" placeholder="Catatan (opsional), mis. nota #123" value="{{ old('type') === $type ? old('note') : '' }}" aria-label="Catatan">
        @include('partials.photo-attach')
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
        @include('partials.photo-attach', ['label' => 'Foto serah terima'])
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

<dialog class="sheet" id="sheet-koreksi" {!! $auto('koreksi') !!} aria-label="Koreksi jumlah">
    <div class="sheet-handle"></div>
    <form method="post" action="{{ route('movements.store', $item) }}" class="sheet-body">
        @csrf <input type="hidden" name="type" value="koreksi">
        <div class="sheet-head"><div><h3>Koreksi jumlah</h3><p class="small muted">Untuk salah hitung/salah input. Barang masuk/keluar pakai tombol Masuk/Keluar.</p></div>{!! $close !!}</div>
        <div class="field">
            @include('partials.stepper', ['name' => 'qty', 'id' => 'qty-koreksi', 'value' => old('type') === 'koreksi' ? old('qty', $item->stock) : $item->stock, 'min' => 0, 'attrs' => 'aria-label="Jumlah sebenarnya"'])
            <span class="small muted center">Jumlah sebenarnya · tercatat {{ $item->stock }} {{ $item->unit }}</span>
            @if (old('type') === 'koreksi') @error('qty') <span class="error center">{{ $message }}</span> @enderror @endif
        </div>
        <input class="input" name="note" maxlength="255" placeholder="Alasan, mis. salah input kemarin" value="{{ old('type') === 'koreksi' ? old('note') : '' }}" required aria-label="Alasan koreksi">
        @if (old('type') === 'koreksi') @error('note') <span class="error">{{ $message }}</span> @enderror @endif
        <button class="btn dark block">Simpan koreksi</button>
    </form>
</dialog>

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
        @include('partials.photo-attach', ['label' => 'Foto kondisi'])
        <button class="btn dark block">Simpan</button>
    </form>
</dialog>
@endsection
