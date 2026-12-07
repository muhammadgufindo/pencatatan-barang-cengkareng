@extends('layouts.app', ['title' => $item->code, 'back' => url()->previous() !== url()->current() ? url()->previous() : route('items.index')])

@section('actions')
    <a href="{{ route('items.edit', $item) }}" class="btn sm soft">Ubah</a>
@endsection

@php
    $openSheet = $errors->any() ? old('type') : null;
    $shareText = "{$item->fullName()} ({$item->code}) — {$item->stock} {$item->unit} di {$item->location->name}";
@endphp

@section('content')
<div class="item-hero">
    @if ($item->photo_path)
        <img src="{{ route('photo', $item->photo_path) }}" alt="Foto {{ $item->name }}">
    @else
        {{ $item->category->icon }}
    @endif
    <span class="code-tag code">{{ $item->code }}</span>
</div>

<div class="item-title stack" style="gap:8px">
    <h2>{{ $item->name }}</h2>
    <div class="row wrap" style="gap:6px">
        @if ($item->size) <span class="badge">📏 {{ $item->size }}</span> @endif
        @if ($item->brand_model) <span class="badge">🏷️ {{ $item->brand_model }}</span> @endif
        <span class="badge">{{ $item->category->icon }} {{ $item->category->name }}</span>
        <span class="badge">{{ $item->type->label() }}</span>
        <span class="badge {{ $item->condition->tone() }}">{{ $item->condition->label() }}</span>
    </div>
    <a href="{{ route('locations.show', $item->location) }}" class="row small bold" style="gap:6px">📍 {{ $item->location->name }}@if($item->location->area)<span class="muted"> · {{ $item->location->area }}</span>@endif</a>
</div>

@if ($item->isOnLoan())
    <div class="notice {{ $item->isLoanOverdue() ? 'bad' : 'info' }}">
        <span class="emo">🤝</span>
        <div class="grow">
            <b>Dipinjam {{ $item->loan_borrower }}</b> di {{ $item->location->name }} sejak {{ $item->loaned_at->translatedFormat('j M, H.i') }}.
            @if ($item->loan_due_at)
                <br>{{ $item->isLoanOverdue() ? '⚠️ Sudah lewat batas kembali '.$item->loan_due_at->translatedFormat('j M Y').'.' : 'Kembali paling lambat '.$item->loan_due_at->translatedFormat('l, j M Y').'.' }}
            @endif
            <button class="btn sm primary" style="margin-top:10px" data-open="sheet-kembali">↩️ Sudah dikembalikan</button>
        </div>
    </div>
@endif

@if ($item->isLow())
    <div class="notice warn"><span class="emo">🛒</span><span>Stok tinggal <b>{{ $item->stock }} {{ $item->unit }}</b> (batas {{ $item->min_stock }}). Sudah masuk <a href="{{ route('shopping') }}" style="text-decoration:underline">daftar belanja</a>.</span></div>
@endif

<div class="card stack">
    <div class="stock-card">
        <div>
            <div class="small muted bold">Jumlah sekarang</div>
            <div class="big">{{ number_format($item->stock, 0, ',', '.') }} <small>{{ $item->unit }}</small></div>
        </div>
        @if ($item->isConsumable() && $item->min_stock)
            <span class="badge {{ $item->isLow() ? 'warn' : 'ok' }}">Min. {{ $item->min_stock }}</span>
        @endif
    </div>
    <div class="stock-actions">
        <button class="btn danger" data-open="sheet-keluar" @disabled($item->stock === 0)>− Keluar</button>
        <button class="btn primary" data-open="sheet-masuk">+ Masuk</button>
    </div>
</div>

<div class="action-grid">
    <button data-open="sheet-pindah"><span class="emo">🚚</span>Pindah</button>
    @if ($item->isOnLoan())
        <button data-open="sheet-kembali"><span class="emo">↩️</span>Kembali</button>
    @else
        <button data-open="sheet-pinjam"><span class="emo">🤝</span>Pinjamkan</button>
    @endif
    <button data-open="sheet-kondisi"><span class="emo">🛠️</span>Kondisi</button>
    <a href="{{ route('labels.show', $item) }}"><span class="emo">🏷️</span>Label QR</a>
    <a href="{{ route('items.create', ['dari' => $item->code]) }}"><span class="emo">🧩</span>Varian lain</a>
    <a href="{{ route('opname.create', $item->location) }}"><span class="emo">✅</span>Cek ruangan</a>
    <a href="https://wa.me/?text={{ rawurlencode($shareText.' '.route('items.show', $item)) }}" target="_blank" rel="noopener" data-share="{{ $shareText }}" data-share-title="{{ $item->code }}" data-share-url="{{ route('items.show', $item) }}"><span class="emo">📤</span>Bagikan</a>
    <a href="{{ route('items.index', ['q' => $item->name]) }}"><span class="emo">🔎</span>Serupa</a>
</div>

@if ($variants->isNotEmpty())
<section>
    <div class="section-title"><h2>🧩 Ukuran / model lain</h2><a href="{{ route('items.create', ['dari' => $item->code]) }}">+ Varian</a></div>
    <div class="card flush list">
        @foreach ($variants as $v) @include('partials.item-row', ['item' => $v]) @endforeach
    </div>
</section>
@endif

<section>
    <div class="section-title"><h2>🗺️ Jejak lokasi</h2><span class="small muted">{{ $journey->count() }} perpindahan</span></div>
    <div class="card">
        <div class="journey">
            @foreach ($journey as $i => $j)
                @php
                    $place = $j->toLocation ?? $j->fromLocation;
                @endphp
                @if ($i > 0) <span class="arrow">→</span> @endif
                <div class="stop {{ $loop->last ? 'now' : '' }}" title="{{ $j->summary() }}">
                    <b>{{ $j->type->icon() }} {{ $place?->name ?? '?' }}</b>
                    <span>{{ $j->created_at->translatedFormat('j M y') }}{{ $j->handler ? ' · '.$j->handler : '' }}</span>
                </div>
            @endforeach
        </div>
        <p class="tiny muted">Geser ke samping untuk melihat seluruh perjalanan barang. Kotak hijau = posisi sekarang.</p>
    </div>
</section>

<section>
    <div class="section-title"><h2>Riwayat</h2><span class="small muted">30 terakhir</span></div>
    <div class="card">
        @foreach ($movements as $m) @include('partials.movement-row') @endforeach
        <p class="tiny muted" style="margin-top:8px">Dicatat pertama oleh {{ $item->creator?->name ?? '—' }} · {{ $item->created_at->translatedFormat('j F Y') }}</p>
    </div>
</section>

@if ($item->notes)
    <div class="card"><div class="small bold" style="margin-bottom:4px">Catatan</div><p class="small" style="white-space:pre-line">{{ $item->notes }}</p></div>
@endif

@can('admin')
    <form method="post" action="{{ route('items.destroy', $item) }}" data-confirm="Hapus {{ $item->fullName() }} dari daftar? Riwayatnya tetap tersimpan.">
        @csrf @method('delete')
        <button class="btn ghost block" style="color:var(--bad)">🗑️ Hapus barang ini</button>
    </form>
@endcan

{{-- ================= Bottom sheets ================= --}}
@php
    $sheet = function (string $type) use ($openSheet) { return $openSheet === $type ? 'data-autoshow' : ''; };
@endphp

@foreach (['masuk' => ['+ Barang masuk', 'Dari pembelian, hibah, atau pengembalian.'], 'keluar' => ['− Barang keluar', 'Diambil / dipakai oleh ruangan.']] as $type => [$heading, $sub])
<dialog class="sheet" id="sheet-{{ $type }}" {!! $sheet($type) !!} aria-labelledby="h-{{ $type }}">
    <div class="sheet-handle"></div>
    <form method="post" action="{{ route('movements.store', $item) }}" enctype="multipart/form-data" class="sheet-body">
        @csrf <input type="hidden" name="type" value="{{ $type }}">
        <div class="sheet-head"><div><h3 id="h-{{ $type }}">{{ $heading }}</h3><p class="small muted">{{ $sub }}</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup">@include('partials.icon', ['name' => 'close', 'size' => 18])</button></div>
        <div class="field">
            <label for="qty-{{ $type }}">Berapa {{ $item->unit }}?</label>
            @include('partials.stepper', ['name' => 'qty', 'id' => 'qty-'.$type, 'value' => old('type') === $type ? old('qty', 1) : 1, 'min' => 1, 'max' => $type === 'keluar' ? $item->stock : null, 'attrs' => 'autofocus'])
            @if ($type === 'keluar') <span class="hint">Tersedia {{ $item->stock }} {{ $item->unit }}</span> @endif
            @if (old('type') === $type) @error('qty') <span class="error">{{ $message }}</span> @enderror @endif
        </div>
        @if ($type === 'keluar')
            <div class="grid-2">
                <div class="field">
                    <label for="to-keluar">Untuk ruangan</label>
                    <select class="input" id="to-keluar" name="to_location_id">
                        <option value="">—</option>
                        @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('to_location_id') == $l->id)>{{ $l->name }}</option>@endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="handler-keluar">Diterima oleh</label>
                    <input class="input" id="handler-keluar" name="handler" maxlength="80" placeholder="Nama" value="{{ old('handler') }}">
                </div>
            </div>
        @endif
        <input class="input" name="note" maxlength="255" placeholder="Catatan (opsional), mis. nota #123" value="{{ old('type') === $type ? old('note') : '' }}">
        <label class="btn soft sm" style="justify-self:start;position:relative">📷 Foto bukti (opsional)<input type="file" name="photo" accept="image/*" capture="environment" data-compress style="position:absolute;inset:0;opacity:0"></label>
        <button class="btn {{ $type === 'keluar' ? 'danger' : 'primary' }} block">Simpan</button>
    </form>
</dialog>
@endforeach

<dialog class="sheet" id="sheet-pindah" {!! $sheet('pindah') !!}>
    <div class="sheet-handle"></div>
    <form method="post" action="{{ route('movements.store', $item) }}" enctype="multipart/form-data" class="sheet-body">
        @csrf <input type="hidden" name="type" value="pindah">
        <div class="sheet-head"><div><h3>🚚 Pindah ruangan</h3><p class="small muted">Sekarang di {{ $item->location->name }}. Untuk pindah permanen.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup">@include('partials.icon', ['name' => 'close', 'size' => 18])</button></div>
        <div class="field">
            <label for="to-pindah">Pindah ke</label>
            <select class="input" id="to-pindah" name="to_location_id" required>
                <option value="" disabled selected>Pilih ruangan…</option>
                @foreach ($locations->where('id', '!=', $item->location_id) as $l)<option value="{{ $l->id }}" @selected(old('to_location_id') == $l->id)>{{ $l->name }}</option>@endforeach
            </select>
            @if (old('type') === 'pindah') @error('to_location_id') <span class="error">{{ $message }}</span> @enderror @endif
        </div>
        <input class="input" name="handler" maxlength="80" placeholder="Dibawa / diterima oleh (opsional)">
        <input class="input" name="note" maxlength="255" placeholder="Alasan (opsional)">
        <button class="btn primary block">Pindahkan</button>
    </form>
</dialog>

<dialog class="sheet" id="sheet-pinjam" {!! $sheet('pinjam') !!}>
    <div class="sheet-handle"></div>
    <form method="post" action="{{ route('movements.store', $item) }}" enctype="multipart/form-data" class="sheet-body">
        @csrf <input type="hidden" name="type" value="pinjam">
        <div class="sheet-head"><div><h3>🤝 Pinjamkan</h3><p class="small muted">Barang dipakai sementara di ruangan lain, nanti kembali ke {{ $item->location->name }}.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup">@include('partials.icon', ['name' => 'close', 'size' => 18])</button></div>
        <div class="field">
            <label for="to-pinjam">Dipakai di ruangan</label>
            <select class="input" id="to-pinjam" name="to_location_id" required>
                <option value="" disabled selected>Pilih ruangan…</option>
                @foreach ($locations->where('id', '!=', $item->location_id) as $l)<option value="{{ $l->id }}" @selected(old('to_location_id') == $l->id)>{{ $l->name }}</option>@endforeach
            </select>
            @if (old('type') === 'pinjam') @error('to_location_id') <span class="error">{{ $message }}</span> @enderror @endif
        </div>
        <div class="field">
            <label for="handler-pinjam">Nama peminjam</label>
            <input class="input" id="handler-pinjam" name="handler" maxlength="80" placeholder="mis. Ns. Rina (Melati)" value="{{ old('handler') }}" required>
            @if (old('type') === 'pinjam') @error('handler') <span class="error">{{ $message }}</span> @enderror @endif
        </div>
        <div class="field">
            <label for="due-pinjam">Kembali paling lambat <span class="hint">(opsional)</span></label>
            <input class="input" type="date" id="due-pinjam" name="due_at" min="{{ today()->toDateString() }}" value="{{ old('due_at', today()->addDays(3)->toDateString()) }}">
        </div>
        <label class="btn soft sm" style="justify-self:start;position:relative">📷 Foto serah terima (opsional)<input type="file" name="photo" accept="image/*" capture="environment" data-compress style="position:absolute;inset:0;opacity:0"></label>
        <button class="btn primary block">Catat peminjaman</button>
    </form>
</dialog>

@if ($item->isOnLoan())
<dialog class="sheet" id="sheet-kembali" {!! $sheet('kembali') !!}>
    <div class="sheet-handle"></div>
    <form method="post" action="{{ route('movements.store', $item) }}" enctype="multipart/form-data" class="sheet-body">
        @csrf <input type="hidden" name="type" value="kembali">
        <div class="sheet-head"><div><h3>↩️ Dikembalikan</h3><p class="small muted">Barang kembali ke {{ $item->loanHome?->name ?? $item->location->name }}.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup">@include('partials.icon', ['name' => 'close', 'size' => 18])</button></div>
        <input class="input" name="handler" maxlength="80" placeholder="Dikembalikan oleh (opsional)">
        <input class="input" name="note" maxlength="255" placeholder="Catatan, mis. ada lecet di sandaran">
        <button class="btn primary block">Ya, sudah kembali</button>
    </form>
</dialog>
@endif

<dialog class="sheet" id="sheet-kondisi" {!! $sheet('kondisi') !!}>
    <div class="sheet-handle"></div>
    <form method="post" action="{{ route('movements.store', $item) }}" enctype="multipart/form-data" class="sheet-body">
        @csrf <input type="hidden" name="type" value="kondisi">
        <div class="sheet-head"><div><h3>🛠️ Kondisi barang</h3><p class="small muted">Laporkan rusak, sudah diperbaiki, atau hilang.</p></div><button type="button" class="icon-btn" data-close aria-label="Tutup">@include('partials.icon', ['name' => 'close', 'size' => 18])</button></div>
        <div class="chips wrap">
            @foreach ($conditions as $c)
                <label class="chip"><input type="radio" name="condition" value="{{ $c->value }}" @checked($item->condition === $c) required> {{ $c->label() }}</label>
            @endforeach
        </div>
        <input class="input" name="note" maxlength="255" placeholder="Apa yang terjadi? mis. roda depan macet">
        <label class="btn soft sm" style="justify-self:start;position:relative">📷 Foto kerusakan (opsional)<input type="file" name="photo" accept="image/*" capture="environment" data-compress style="position:absolute;inset:0;opacity:0"></label>
        <button class="btn primary block">Simpan kondisi</button>
    </form>
</dialog>
@endsection
