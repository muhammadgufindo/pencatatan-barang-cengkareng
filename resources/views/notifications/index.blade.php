@extends('layouts.app', ['title' => 'Notifikasi', 'back' => route('dashboard')])

@php
    // Waktu ringkas: "Baru saja", "5 mnt", "3 jam", "2 hari", lalu tanggal.
    $ago = function (string $iso) {
        $at = \Illuminate\Support\Carbon::parse($iso);
        $min = (int) $at->diffInMinutes(now());

        return match (true) {
            $min < 1 => 'Baru saja',
            $min < 60 => $min.' mnt',
            $min < 1440 => intdiv($min, 60).' jam',
            $min < 10080 => intdiv($min, 1440).' hari',
            default => $at->translatedFormat('j M'),
        };
    };
@endphp

@section('content')
@if ($alerts->isEmpty())
    <div class="card"><div class="empty">@include('partials.icon', ['name' => 'bell', 'size' => 32])<strong>Belum ada notifikasi</strong><span class="small">Muncul saat stok habis atau menipis</span></div></div>
@else
    <div class="card flush list">
        @foreach ($alerts as $a)
            <a href="{{ $a['url'] }}" class="li note-row {{ $a['id'] > $seen ? 'unread' : '' }}">
                <span class="note-ic {{ $a['tone'] }}">@include('partials.icon', ['name' => $a['tone'] === 'bad' ? 'alert' : 'bell', 'size' => 18])</span>
                <span class="grow" style="min-width:0">
                    <span class="t" style="display:block">{{ $a['title'] }}</span>
                    <span class="s" style="display:block">{{ $a['body'] }}</span>
                </span>
                <span class="tiny muted" style="flex:none">{{ $ago($a['at']) }}</span>
            </a>
        @endforeach
    </div>
@endif

<section>
    <div class="sec"><h2>Bunyi & notifikasi HP</h2></div>
    <div class="card stack">
        <button type="button" class="btn dark block" id="notify-enable">@include('partials.icon', ['name' => 'bell', 'size' => 18]) Aktifkan & tes bunyi</button>
        <p class="tiny muted center" id="notify-status">Bunyi saat stok habis/menipis, dari mutasi siapa pun</p>
    </div>
</section>
@endsection
