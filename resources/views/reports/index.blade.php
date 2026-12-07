@extends('layouts.app', ['title' => 'Laporan', 'back' => route('more')])

@section('actions')
    <button class="circle-btn no-print" onclick="window.print()" aria-label="Cetak / PDF">@include('partials.icon', ['name' => 'printer', 'size' => 18])</button>
@endsection

@php
    $trendMax = max(1, $trend->max(fn ($t) => max($t['in'], $t['out'])));
    $topMax = max(1, (int) $topUsed->max('total'));
    $roomMax = max(1, (int) $byRoom->max('total'));
    $condMax = max(1, $conditions->max('total'));
@endphp

@section('content')
<form method="get" class="no-print">
    @include('partials.month-select', ['value' => $month->format('Y-m')])
</form>

<div class="stats">
    <div class="stat hero" style="grid-template-columns:1fr 1fr">
        <span class="stack" style="gap:14px"><span class="lbl"><i></i>Unit masuk</span><span class="num">{{ number_format($summary['in'], 0, ',', '.') }}</span></span>
        <span class="stack" style="gap:14px"><span class="lbl"><i style="background:#8fa8ff"></i>Unit keluar</span><span class="num">{{ number_format($summary['out'], 0, ',', '.') }}</span></span>
    </div>
    <div class="stat"><span class="lbl"><i></i>Nilai stok sekarang</span><span class="num" style="font-size:24px;line-height:1.2">{{ rupiah($stockValue) }}</span></div>
    <div class="stat"><span class="lbl"><i style="background:var(--warn)"></i>Belanja bulan ini</span><span class="num" style="font-size:24px;line-height:1.2">{{ rupiah($spent) }}</span></div>
    <div class="stat"><span class="lbl"><i style="background:var(--accent)"></i>Kali pindah/pinjam</span><span class="num">{{ $summary['moves'] }}</span></div>
    <div class="stat"><span class="lbl"><i style="background:var(--ok)"></i>Selisih saat cek ruangan</span><span class="num">{{ $summary['checks'] }}</span></div>
</div>

<section class="card">
    <div class="sec" style="margin-top:0"><h2>6 bulan</h2>
        <div class="legend"><span><i></i>Masuk</span><span><i class="out"></i>Keluar</span></div>
    </div>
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
</section>

<section class="card">
    <div class="sec" style="margin-top:0"><h2>Paling banyak dipakai</h2><span>unit keluar</span></div>
    @forelse ($topUsed as $row)
        <div class="bar-row">
            <span class="ellipsis">{{ $row->item?->fullName() }}</span>
            <span class="track-bar"><span class="fill" style="width:{{ round($row->total / $topMax * 100) }}%"></span></span>
            <b>{{ $row->total }}</b>
        </div>
    @empty
        <p class="small muted">Belum ada.</p>
    @endforelse
</section>

<section class="card">
    <div class="sec" style="margin-top:0"><h2>Pemakaian per ruangan</h2><span>unit keluar</span></div>
    @forelse ($byRoom as $row)
        <div class="bar-row">
            <span class="ellipsis">{{ $row->toLocation?->name }}</span>
            <span class="track-bar"><span class="fill accent" style="width:{{ round($row->total / $roomMax * 100) }}%"></span></span>
            <b>{{ $row->total }}</b>
        </div>
    @empty
        <p class="small muted">Belum ada.</p>
    @endforelse
</section>

@if ($valueByCategory->isNotEmpty())
@php
    $valueMax = max(1, $valueByCategory->max());
@endphp
<section class="card">
    <div class="sec" style="margin-top:0"><h2>Nilai stok per kategori</h2></div>
    @foreach ($valueByCategory as $name => $value)
        <div class="bar-row">
            <span class="ellipsis">{{ $name }}</span>
            <span class="track-bar"><span class="fill" style="width:{{ round($value / $valueMax * 100) }}%"></span></span>
            <b class="small">{{ rupiah($value) }}</b>
        </div>
    @endforeach
</section>
@endif

<section class="card">
    <div class="sec" style="margin-top:0"><h2>Kondisi barang</h2><span>jenis barang</span></div>
    @foreach ($conditions as $label => $c)
        <div class="bar-row">
            <span>{{ $label }}</span>
            <span class="track-bar"><span class="fill {{ $c['tone'] }}" style="width:{{ round($c['total'] / $condMax * 100) }}%"></span></span>
            <b>{{ $c['total'] }}</b>
        </div>
    @endforeach
</section>

<section class="card flush list menu no-print">
    <a class="li" href="{{ route('reports.items') }}"><span class="ic">@include('partials.icon', ['name' => 'excel', 'size' => 20])</span><span class="t">Unduh daftar barang <span class="muted small">untuk Excel</span></span>@include('partials.icon', ['name' => 'chev', 'size' => 18])</a>
    <a class="li" href="{{ route('reports.movements', ['bulan' => $month->format('Y-m')]) }}"><span class="ic">@include('partials.icon', ['name' => 'excel', 'size' => 20])</span><span class="t">Unduh mutasi {{ $month->translatedFormat('F Y') }} <span class="muted small">untuk Excel</span></span>@include('partials.icon', ['name' => 'chev', 'size' => 18])</a>
</section>

<section class="card stack on-white no-print">
    <div class="sec" style="margin:0"><h2>Pindahkan data dari spreadsheet lama</h2></div>
    <ol class="small muted" style="margin:0;padding-left:18px;display:grid;gap:4px">
        <li><a href="{{ route('reports.template') }}" style="text-decoration:underline;color:var(--ink)">Unduh contoh kolom</a>, salin data dari spreadsheet lama ke sana.</li>
        <li>Simpan sebagai CSV (Excel: <i>Simpan sebagai → CSV</i>).</li>
        <li>Pilih filenya di bawah, data langsung masuk.</li>
    </ol>
    <form method="post" action="{{ route('reports.import') }}" enctype="multipart/form-data">
        @csrf
        <label class="btn dark block file-btn">@include('partials.icon', ['name' => 'upload', 'size' => 18]) <span data-filename>Pilih file & impor</span><input type="file" name="file" accept=".csv,text/csv" required aria-label="File CSV" onchange="this.form.requestSubmit()"></label>
        @error('file') <span class="error">{{ $message }}</span> @enderror
    </form>
</section>
@endsection
