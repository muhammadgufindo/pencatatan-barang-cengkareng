<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kartu stok {{ $item->code }} · {{ $month->translatedFormat('F Y') }}</title>
    <link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body style="background:#fff">
<div class="print-bar">
    <a href="{{ route('items.show', $item) }}" class="circle-btn" style="background:var(--sunken)" aria-label="Kembali">{!! \App\Support\Icon::svg('back', 20) !!}</a>
    <form method="get" class="grow">@include('partials.month-select', ['value' => $month->format('Y-m'), 'attrs' => 'style="min-height:44px;padding:8px 40px 8px 14px;background-color:var(--sunken)"'])</form>
    <button class="btn sm dark" onclick="window.print()">{!! \App\Support\Icon::svg('printer', 16) !!} Cetak</button>
</div>

<main class="stock-card">
    <header>
        <div>
            <div class="small muted">Kartu Stok · Bagian Rumah Tangga</div>
            <h1>{{ $item->fullName() }}</h1>
        </div>
        <dl>
            <div><dt>Kode</dt><dd class="code">{{ $item->code }}</dd></div>
            <div><dt>Satuan</dt><dd>{{ $item->unit }}</dd></div>
            <div><dt>Lokasi</dt><dd>{{ $item->location->name }}</dd></div>
            <div><dt>Periode</dt><dd>{{ $month->translatedFormat('F Y') }}</dd></div>
        </dl>
    </header>

    <div class="table-scroll"><table>
        <thead>
            <tr><th>Tanggal</th><th>Uraian</th><th class="n">Masuk</th><th class="n">Keluar</th><th class="n">Sisa</th><th>Petugas</th></tr>
        </thead>
        <tbody>
            <tr class="sub"><td>{{ $month->translatedFormat('j M') }}</td><td>Saldo awal</td><td></td><td></td><td class="n">{{ $opening }}</td><td></td></tr>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['m']->created_at->translatedFormat('j M, H.i') }}</td>
                    <td>{{ $row['m']->summary() }}@if ($row['m']->handler || $row['m']->note)<div class="muted tiny">{{ collect([$row['m']->handler, $row['m']->note])->filter()->implode(' · ') }}</div>@endif</td>
                    <td class="n">{{ $row['in'] ?: '' }}</td>
                    <td class="n">{{ $row['out'] ?: '' }}</td>
                    <td class="n"><b>{{ $row['m']->stock_after }}</b></td>
                    <td>{{ $row['m']->user?->firstName() }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted center" style="padding:20px">Tidak ada mutasi bulan ini</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr><td colspan="2">Jumlah · saldo akhir</td><td class="n">{{ $rows->sum('in') }}</td><td class="n">{{ $rows->sum('out') }}</td><td class="n">{{ $closing }}</td><td></td></tr>
        </tfoot>
    </table></div>

    <div class="signs">
        <div><div>Dibuat oleh,<br>Petugas</div><span></span><small>( nama &amp; NIP )</small></div>
        <div><div>Mengetahui,<br>Kepala Bagian Rumah Tangga</div><span></span><small>( nama &amp; NIP )</small></div>
    </div>
</main>
</body>
</html>
