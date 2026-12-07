{{-- Pilihan bulan berbahasa Indonesia (pengganti <input type=month> yang tampil berbahasa Inggris). --}}
<select name="bulan" class="input" aria-label="Bulan" onchange="this.form.submit()" {!! $attrs ?? '' !!}>
    @if ($all ?? false)<option value="">Semua bulan</option>@endif
    @foreach (range(0, 11) as $back)
        @php
            $m = now()->startOfMonth()->subMonthsNoOverflow($back);
        @endphp
        <option value="{{ $m->format('Y-m') }}" @selected($value === $m->format('Y-m'))>{{ $back === 0 ? 'Bulan ini · ' : '' }}{{ $m->translatedFormat('F Y') }}</option>
    @endforeach
</select>
