<div class="tl">
    <span class="dot">{{ $m->type->icon() }}</span>
    <div style="min-width:0">
        @if ($showItem ?? false)
            <a href="{{ $m->item && ! $m->item->trashed() ? route('items.show', $m->item) : '#' }}" class="bold ellipsis" style="display:block">{{ $m->item?->fullName() ?? 'Barang dihapus' }}</a>
        @endif
        <div class="what">{{ $m->summary() }}</div>
        @if ($m->handler || $m->note)
            <div class="small muted">
                @if ($m->handler) {{ $m->type === \App\Enums\MovementType::Pinjam ? 'Peminjam' : 'Penerima' }}: <b>{{ $m->handler }}</b> @endif
                @if ($m->handler && $m->note) · @endif
                {{ $m->note }}
            </div>
        @endif
        <div class="who">{{ $m->user?->name ?? 'Sistem' }} · {{ $m->created_at->translatedFormat('j M Y, H.i') }} · {{ $m->created_at->diffForHumans() }}</div>
        @if ($m->photo_path)
            <a href="{{ route('photo', $m->photo_path) }}" target="_blank"><img class="proof" src="{{ route('photo', $m->photo_path) }}" alt="Foto bukti" loading="lazy"></a>
        @endif
    </div>
</div>
