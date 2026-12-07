{{-- Komponen scan: kamera live (HTTPS/localhost) → atau foto label (jalan di semua HP) → atau ketik kode. --}}
<div class="scan-box" data-scanner @isset($autostart) data-autostart @endisset>
    <div class="scanner">
        <video playsinline muted></video>
        <div class="frame" hidden></div>
        <div class="laser" hidden></div>
        <div class="scan-idle">@include('partials.icon', ['name' => 'scan', 'size' => 40, 'stroke' => 1.25])</div>
    </div>
    <p class="small muted center" data-scan-status>{{ $hint ?? 'Arahkan ke QR label atau barcode kemasan' }}</p>
    <div class="btn-row">
        <button type="button" class="btn dark" data-scan-live>@include('partials.icon', ['name' => 'scan', 'size' => 18]) Kamera</button>
        <label class="btn file-btn" style="justify-self:stretch">@include('partials.icon', ['name' => 'camera', 'size' => 18]) Foto label<input type="file" accept="image/*" capture="environment" data-scan-photo></label>
    </div>
</div>
