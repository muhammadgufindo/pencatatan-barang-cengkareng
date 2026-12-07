<div class="ev">
    <span class="ic">@include('partials.icon', ['name' => $m->type->icon(), 'size' => 18])</span>
    <div style="min-width:0">
        @if ($showItem ?? false)
            <a href="{{ $m->item && ! $m->item->trashed() ? route('items.show', $m->item) : '#' }}" class="t ellipsis" style="display:block">{{ $m->item?->fullName() ?? 'Barang dihapus' }}</a>
            <div class="small ellipsis">{{ $m->summary() }}</div>
        @else
            <div class="t">{{ $m->summary() }}</div>
        @endif
        <div class="s ellipsis">{{ collect([$m->handler, $m->note, $m->user?->firstName() ?? 'Sistem', $m->created_at->translatedFormat('j M, H.i')])->filter()->implode(' · ') }}</div>
        @if ($m->photo_path)
            <a href="{{ route('photo', $m->photo_path) }}" target="_blank"><img class="proof" src="{{ route('photo', $m->photo_path) }}" alt="Foto bukti" loading="lazy"></a>
        @endif
    </div>
</div>
