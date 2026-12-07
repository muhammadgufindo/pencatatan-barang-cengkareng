{{-- Lampiran foto bukti dengan pratinjau sebelum disimpan. --}}
<label class="photo-pick attach">
    <span class="attach-empty">@include('partials.icon', ['name' => 'camera', 'size' => 20]) {{ $label ?? 'Tambah foto bukti' }} <span class="opt">· opsional</span></span>
    <span class="retake" hidden>@include('partials.icon', ['name' => 'camera', 'size' => 14]) Ganti</span>
    <button type="button" class="attach-clear circle-btn" hidden aria-label="Hapus foto">@include('partials.icon', ['name' => 'close', 'size' => 16])</button>
    <input type="file" name="photo" accept="image/*" capture="environment" data-compress>
</label>
