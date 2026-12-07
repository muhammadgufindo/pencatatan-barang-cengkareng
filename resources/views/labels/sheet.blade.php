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
    <a href="{{ $back }}" class="circle-btn" style="background:var(--sunken)" aria-label="Kembali">{!! \App\Support\Icon::svg('back', 20) !!}</a>
    <span class="grow bold" style="line-height:1.25">{{ $title }}<span class="muted small" style="display:block;font-weight:500">{{ $items->count() }} label · ukuran A4</span></span>
    <button class="btn sm dark" onclick="window.print()">{!! \App\Support\Icon::svg('printer', 16) !!} Cetak</button>
</div>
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
