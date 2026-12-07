@extends('layouts.app', ['title' => 'Laporan', 'back' => route('more')])

@section('actions')
    <button class="btn sm soft no-print" onclick="window.print()">🖨️ PDF</button>
@endsection

@php
    $trendMax = max(1, $trend->max(fn ($t) => max($t['in'], $t['out'])));
    $topMax = max(1, (int) $topUsed->max('total'));
    $roomMax = max(1, (int) $byRoom->max('total'));
    $condMax = max(1, $conditions->max('total'));
@endphp

@section('content')
<form method="get" class="row no-print">
    <input type="month" name="bulan" class="input grow" value="{{ $month->format('Y-m') }}" max="{{ now()->format('Y-m') }}" aria-label="Bulan laporan" onchange="this.form.submit()">
</form>

<div>
    <p class="small muted bold">Laporan bulan</p>
    <h2 style="font-size:24px;font-weight:800">{{ $month->translatedFormat('F Y') }}</h2>
</div>

<div class="stats">
    <div class="stat"><span class="num">{{ number_format($summary['in'], 0, ',', '.') }}</span><span class="lbl">Unit masuk</span></div>
    <div class="stat warn"><span class="num">{{ number_format($summary['out'], 0, ',', '.') }}</span><span class="lbl">Unit keluar</span></div>
    <div class="stat info"><span class="num">{{ $summary['moves'] }}</span><span class="lbl">Pindah / pinjam</span></div>
    <div class="stat"><span class="num">{{ $summary['checks'] }}</span><span class="lbl">Barang dicek</span></div>
</div>

<section class="card">
    <div class="section-title"><h2>Masuk vs keluar, 6 bulan</h2></div>
    <div class="trend" role="img" aria-label="Grafik barang masuk dan keluar enam bulan terakhir">
        @foreach ($trend as $t)
            <div class="col">
                <div class="pair">
                    <i style="height:{{ round($t['in'] / $trendMax * 100) }}%" title="Masuk {{ $t['in'] }}"></i>
                    <i class="out" style="height:{{ round($t['out'] / $trendMax * 100) }}%" title="Keluar {{ $t['out'] }}"></i>
                </div>
                <span>{{ $t['label'] }}</span>
            </div>
        @endforeach
    </div>
    <div class="legend" style="margin-top:10px"><span><i></i>Masuk</span><span><i class="out"></i>Keluar</span></div>
</section>

<section class="card">
    <div class="section-title"><h2>Paling banyak dipakai</h2></div>
    @forelse ($topUsed as $row)
        <div class="bars" style="margin-bottom:10px">
            <div class="bar-row">
                <span class="ellipsis">{{ $row->item?->fullName() }}</span>
                <span class="track"><span class="fill warn" style="display:block;width:{{ round($row->total / $topMax * 100) }}%"></span></span>
                <b>{{ $row->total }} <span class="muted tiny">{{ $row->item?->unit }}</span></b>
            </div>
        </div>
    @empty
        <p class="small muted">Belum ada barang keluar bulan ini.</p>
    @endforelse
</section>

<section class="card">
    <div class="section-title"><h2>Pemakaian per ruangan</h2></div>
    @forelse ($byRoom as $row)
        <div class="bars" style="margin-bottom:10px">
            <div class="bar-row">
                <span class="ellipsis">{{ $row->toLocation?->name }}</span>
                <span class="track"><span class="fill" style="display:block;width:{{ round($row->total / $roomMax * 100) }}%"></span></span>
                <b>{{ $row->total }} <span class="muted tiny">({{ $row->times }}×)</span></b>
            </div>
        </div>
    @empty
        <p class="small muted">Belum ada pengambilan yang dicatat tujuannya.</p>
    @endforelse
</section>

<section class="card">
    <div class="section-title"><h2>Kondisi semua barang</h2></div>
    <div class="bars">
        @foreach ($conditions as $label => $c)
            <div class="bar-row">
                <span>{{ $label }}</span>
                <span class="track"><span class="fill {{ $c['tone'] === 'ok' ? '' : $c['tone'] }}" style="display:block;width:{{ round($c['total'] / $condMax * 100) }}%"></span></span>
                <b>{{ $c['total'] }}</b>
            </div>
        @endforeach
    </div>
</section>

<section class="card stack no-print">
    <div class="section-title" style="margin:0"><h2>📤 Unduh untuk Excel</h2></div>
    <a class="btn soft block" href="{{ route('reports.items') }}">Daftar semua barang (.csv)</a>
    <a class="btn soft block" href="{{ route('reports.movements', ['bulan' => $month->format('Y-m')]) }}">Riwayat {{ $month->translatedFormat('F Y') }} (.csv)</a>
</section>

<section class="card stack no-print">
    <div class="section-title" style="margin:0"><h2>🏷️ Cetak label QR</h2></div>
    <form method="get" action="{{ route('labels.sheet') }}" class="row">
        <select name="ruangan" class="input grow" aria-label="Ruangan">
            <option value="">Semua barang</option>
            @foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach
        </select>
        <button class="btn primary">Buka</button>
    </form>
</section>

<section class="card stack no-print">
    <div class="section-title" style="margin:0"><h2>📥 Pindahan dari spreadsheet lama</h2></div>
    <p class="small muted">Simpan spreadsheet lama sebagai CSV dengan kolom seperti template, lalu unggah. Kategori & ruangan yang belum ada dibuat otomatis.</p>
    <a class="btn sm block" href="{{ route('reports.template') }}">Unduh template CSV</a>
    <form method="post" action="{{ route('reports.import') }}" enctype="multipart/form-data" class="stack">
        @csrf
        <input type="file" name="file" accept=".csv,text/csv" class="input" required>
        @error('file') <span class="error">{{ $message }}</span> @enderror
        <button class="btn primary block">Impor</button>
    </form>
</section>
@endsection
