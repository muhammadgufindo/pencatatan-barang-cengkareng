@extends('layouts.app', ['title' => 'Belanja', 'back' => route('more')])

@section('content')
@if ($items->isEmpty())
    <div class="card empty">@include('partials.icon', ['name' => 'check', 'size' => 32])<strong>Stok aman</strong></div>
@else
    <div class="count-line"><span class="num">{{ $items->count() }}</span><span class="small muted">perlu dibeli</span></div>
    <div class="card flush list">
        @foreach ($items as $item)
            @include('partials.item-li', [
                'sub' => 'Sisa '.$item->stock.' · min '.$item->min_stock,
                'right' => '<span class="v"><b>+'.$item->restockSuggestion().'</b><small>'.e($item->unit).'</small></span>',
            ])
        @endforeach
    </div>

    <textarea id="share-text" hidden readonly>{{ $shareText }}</textarea>
    <a class="btn dark block" href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'chat', 'size' => 18]) Kirim ke WhatsApp</a>
    <div class="btn-row">
        <button class="btn" data-copy="share-text">@include('partials.icon', ['name' => 'copy', 'size' => 18]) Salin</button>
        <button class="btn" onclick="window.print()">@include('partials.icon', ['name' => 'printer', 'size' => 18]) Cetak</button>
    </div>
@endif
@endsection
