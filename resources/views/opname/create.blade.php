@extends('layouts.app', ['title' => 'Cek '.$location->name, 'back' => route('locations.show', $location)])

@section('content')
<div class="notice info">
    <span class="emo">🧭</span>
    <span>Keliling ruangan, cocokkan barangnya. <b>Yang sesuai biarkan saja</b> — cukup ubah yang jumlah atau kondisinya beda.</span>
</div>

@if ($items->isEmpty())
    <div class="card empty"><div class="emo">📭</div><strong>Belum ada barang di ruangan ini</strong></div>
@else
<form method="post" action="{{ route('opname.store', $location) }}" data-opname class="stack">
    @csrf
    @foreach ($items as $item)
        <div class="card stack" data-opname-row data-condition="{{ $item->condition->value }}" style="gap:10px">
            <div class="row">
                @include('partials.thumb')
                <div class="grow">
                    <div class="bold ellipsis">{{ $item->fullName() }}</div>
                    <div class="small muted">Tercatat {{ $item->stock }} {{ $item->unit }} · <span class="code">{{ $item->code }}</span></div>
                </div>
                <span class="badge warn diff-badge" hidden>Beda</span>
            </div>
            <div class="row wrap between">
                <span class="small bold">Jumlah ditemukan</span>
                @include('partials.stepper', ['name' => "items[{$item->id}][qty]", 'id' => "qty-{$item->id}", 'value' => $item->stock, 'class' => 'sm', 'attrs' => 'data-system="'.$item->stock.'"'])
            </div>
            <div class="chips">
                @foreach ($conditions as $c)
                    <label class="chip" style="min-height:36px;font-size:13px"><input type="radio" name="items[{{ $item->id }}][condition]" value="{{ $c->value }}" @checked($item->condition === $c)> {{ $c->label() }}</label>
                @endforeach
            </div>
        </div>
    @endforeach

    <div class="sticky-submit">
        <div class="center small bold" id="diff-count" style="background:var(--surface);border-radius:12px;padding:8px;box-shadow:var(--shadow)">Semua sesuai catatan</div>
        <button class="btn primary block">✅ Selesai cek ({{ $items->count() }} barang)</button>
    </div>
</form>
@endif
@endsection
