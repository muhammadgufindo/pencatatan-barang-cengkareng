<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body style="background:#fff">
<div class="print-bar">
    <a href="{{ $back }}" class="btn sm">← Kembali</a>
    <span class="grow bold ellipsis">{{ $title }} · {{ $items->count() }} label</span>
    <button class="btn sm primary" onclick="window.print()">🖨️ Cetak</button>
</div>
<p class="small muted no-print" style="padding:12px 16px 0">Tempel label di bagian barang yang mudah terlihat. Scan pakai menu <b>Scan</b> atau kamera HP biasa.</p>
<div class="labels">
    @foreach ($items as $item)
        <div class="qr-label">
            {!! \App\Support\Qr::svg(route('items.show', $item), 184) !!}
            <div style="min-width:0">
                <div class="t">{{ \Illuminate\Support\Str::limit($item->fullName(), 48) }}</div>
                <div class="s">{{ $item->location->name }}</div>
                <div class="c">{{ $item->code }}</div>
                <div class="s">Milik Bag. Rumah Tangga</div>
            </div>
        </div>
    @endforeach
</div>
</body>
</html>
