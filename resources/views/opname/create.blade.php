@extends('layouts.app', ['title' => 'Cek '.$location->name, 'back' => route('locations.show', $location), 'formPage' => true])

@section('content')
@if ($items->isEmpty())
    <div class="card empty">@include('partials.icon', ['name' => 'box', 'size' => 32])<strong>Belum ada barang</strong></div>
@else
<div class="banner info">@include('partials.icon', ['name' => 'check-list', 'size' => 20])<span>Cocokkan barang di ruangan. <b>Yang sesuai biarkan</b>, ubah yang jumlah atau kondisinya beda.</span></div>
<form method="post" action="{{ route('opname.store', $location) }}" data-opname class="stack">
    @csrf
    @foreach ($items as $item)
        <div class="card stack on-white" data-opname-row data-condition="{{ $item->condition->value }}" style="gap:12px">
            <div class="row">
                @include('partials.media', ['item' => $item, 'class' => 'thumb'])
                <div class="grow">
                    <div class="bold ellipsis">{{ $item->fullName() }}</div>
                    <div class="small muted">Tercatat {{ $item->stock }} {{ $item->unit }}</div>
                </div>
                <span class="pill warn diff-badge" hidden>Beda</span>
            </div>
            <div class="row between">
                <span class="small muted">Jumlah di ruangan</span>
                @include('partials.stepper', ['name' => "items[{$item->id}][qty]", 'id' => "qty-{$item->id}", 'value' => $item->stock, 'class' => 'sm', 'attrs' => 'data-system="'.$item->stock.'" aria-label="Jumlah ditemukan"'])
            </div>
            <div class="chips wrap">
                @foreach ($conditions as $c)
                    <label class="chip" style="height:36px;font-size:13px"><input type="radio" name="items[{{ $item->id }}][condition]" value="{{ $c->value }}" @checked($item->condition === $c)> {{ $c->label() }}</label>
                @endforeach
            </div>
        </div>
    @endforeach

    <a href="{{ route('items.create', ['ruangan' => $location->id]) }}" class="btn block">@include('partials.icon', ['name' => 'plus', 'size' => 18]) Ada barang lain yang belum terdaftar</a>

    <div class="sticky-submit">
        <button class="btn dark block"><span id="diff-count">Semua sesuai</span> · Selesai cek</button>
    </div>
</form>
@endif
@endsection
