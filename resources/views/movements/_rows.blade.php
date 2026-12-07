@php
    $lastDay = null;
@endphp
@foreach ($movements as $m)
    @php
        $day = $m->created_at->translatedFormat('l, j F');
    @endphp
    @if ($day !== $lastDay)
        <div class="day">{{ $day }}</div>
        @php
            $lastDay = $day;
        @endphp
    @endif
    @include('partials.movement-row', ['showItem' => true])
@endforeach
@if ($movements->hasMorePages())
    <a href="{{ $movements->nextPageUrl() }}" class="btn block soft load-more" style="margin:10px 0" data-next="{{ $movements->nextPageUrl() }}">Muat lagi</a>
@endif
