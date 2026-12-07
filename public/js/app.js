// Jepret — JavaScript murni, tanpa framework & tanpa build step.
(() => {
  'use strict';

  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];
  const PHOTO_KEY = 'jepret:pending-photo';

  /* ---------- Foto: kecilkan di HP sebelum upload (hemat kuota & cepat) ---------- */
  async function compress(file, maxSide = 1400, quality = 0.82) {
    if (!file || !file.type.startsWith('image/')) return file;
    try {
      const url = URL.createObjectURL(file);
      const img = await new Promise((resolve, reject) => {
        const el = new Image();
        el.onload = () => resolve(el);
        el.onerror = reject;
        el.src = url;
      });
      const scale = Math.min(1, maxSide / Math.max(img.naturalWidth, img.naturalHeight));
      const canvas = document.createElement('canvas');
      canvas.width = Math.round(img.naturalWidth * scale);
      canvas.height = Math.round(img.naturalHeight * scale);
      canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
      URL.revokeObjectURL(url);
      const blob = await new Promise((r) => canvas.toBlob(r, 'image/jpeg', quality));
      if (!blob || blob.size >= file.size) return file;
      return new File([blob], (file.name || 'foto').replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
    } catch {
      return file; // format tak dikenal browser (mis. HEIC di desktop): kirim apa adanya
    }
  }

  function setInputFile(input, file) {
    const dt = new DataTransfer();
    dt.items.add(file);
    input.files = dt.files;
  }

  function showPreview(input, file) {
    const box = input.closest('.photo-pick');
    if (!box) return;
    let img = $('img', box);
    if (!img) {
      img = document.createElement('img');
      img.alt = 'Pratinjau foto';
      box.prepend(img);
    }
    img.src = URL.createObjectURL(file);
    box.classList.add('has-photo');
    const retake = $('.retake', box);
    if (retake) retake.hidden = false;
  }

  $$('input[type=file][data-compress]').forEach((input) => {
    input.addEventListener('change', async () => {
      const file = input.files[0];
      if (!file) return;
      showPreview(input, file);
      const small = await compress(file);
      if (small !== file) setInputFile(input, small);
    });
  });

  /* ---------- Tombol kamera di navigasi: satu tap langsung kamera ---------- */
  const quickCam = $('#quick-cam');
  if (quickCam) {
    quickCam.addEventListener('change', async () => {
      const file = quickCam.files[0];
      if (!file) return;
      const formInput = $('#photo-input');
      const small = await compress(file);
      if (formInput) {
        // Sudah di halaman tambah barang: langsung isi foto di form.
        setInputFile(formInput, small);
        showPreview(formInput, small);
        quickCam.value = '';
        $('#name')?.focus();
        return;
      }
      try {
        const data = await new Promise((resolve, reject) => {
          const reader = new FileReader();
          reader.onload = () => resolve(reader.result);
          reader.onerror = reject;
          reader.readAsDataURL(small);
        });
        sessionStorage.setItem(PHOTO_KEY, data);
      } catch { /* sessionStorage penuh/diblokir: tetap lanjut, foto bisa diambil ulang */ }
      location.href = quickCam.dataset.target;
    });
  }

  // Halaman tambah barang mengambil foto yang tadi dijepret dari navigasi.
  const photoInput = $('#photo-input');
  if (photoInput) {
    try {
      const data = sessionStorage.getItem(PHOTO_KEY);
      if (data) {
        sessionStorage.removeItem(PHOTO_KEY);
        fetch(data).then((r) => r.blob()).then((blob) => {
          const file = new File([blob], 'jepret.jpg', { type: blob.type || 'image/jpeg' });
          setInputFile(photoInput, file);
          showPreview(photoInput, file);
          $('#name')?.focus();
        });
      }
    } catch { /* abaikan */ }
  }

  // Tampilkan nama file yang dipilih pada tombol file.
  document.addEventListener('change', (e) => {
    const label = e.target.closest('.file-btn');
    const name = label && $('[data-filename]', label);
    if (name && e.target.files[0]) name.textContent = e.target.files[0].name;
  });

  /* ---------- Stepper − / + ---------- */
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-step]');
    if (!btn) return;
    const input = $('input', btn.closest('.stepper'));
    const min = input.min === '' ? -Infinity : Number(input.min);
    const max = input.max === '' ? Infinity : Number(input.max);
    const next = Math.min(max, Math.max(min, (Number(input.value) || 0) + Number(btn.dataset.step)));
    input.value = next;
    input.dispatchEvent(new Event('input', { bubbles: true }));
    navigator.vibrate?.(8);
  });

  /* ---------- Jenis barang: stok minimum hanya untuk habis pakai ---------- */
  $$('[data-type-toggle]').forEach((radio) => {
    const sync = () => {
      const type = $('[data-type-toggle]:checked')?.value;
      $$('[data-only-type]').forEach((el) => { el.hidden = el.dataset.onlyType !== type; });
    };
    radio.addEventListener('change', sync);
    sync();
  });

  /* ---------- Bottom sheet pakai <dialog> bawaan browser ---------- */
  document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-open]');
    if (opener) {
      const dialog = document.getElementById(opener.dataset.open);
      dialog?.showModal();
      $('[autofocus]', dialog)?.focus();
      return;
    }
    if (e.target.closest('[data-close]')) {
      e.target.closest('dialog')?.close();
      return;
    }
    if (e.target.tagName === 'DIALOG') e.target.close(); // ketuk area gelap = tutup
  });
  // Buka sheet otomatis kalau ada error validasi di dalamnya.
  $$('dialog[data-autoshow]').forEach((d) => d.showModal());

  /* ---------- Cegah tombol simpan ditekan dua kali ---------- */
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.dataset.confirm && !confirm(form.dataset.confirm)) {
      e.preventDefault();
      return;
    }
    if (form.method.toLowerCase() === 'get') return;
    setTimeout(() => {
      $$('button[type=submit], button:not([type])', form).forEach((b) => {
        b.dataset.label ??= b.innerHTML;
        b.disabled = true;
        if (b === e.submitter) b.textContent = form.dataset.busy || 'Menyimpan…';
      });
    }, 0);
  });

  // Tombol "Back" memulihkan halaman dari cache browser: kembalikan tombol ke keadaan semula.
  window.addEventListener('pageshow', (e) => {
    if (!e.persisted) return;
    $$('button[data-label]').forEach((b) => {
      b.disabled = false;
      b.innerHTML = b.dataset.label;
    });
  });

  /* ---------- Pencarian langsung (tanpa reload) ---------- */
  const live = $('form[data-live]');
  if (live) {
    const results = $('#results');
    let timer;
    let controller;
    const run = () => {
      const params = new URLSearchParams(new FormData(live));
      for (const [k, v] of [...params]) if (!v || (k === 'f' && v === 'semua')) params.delete(k);
      const url = live.action + (params.toString() ? '?' + params : '');
      controller?.abort();
      controller = new AbortController();
      results.style.opacity = '.55';
      fetch(url, { headers: { 'X-Partial': '1' }, signal: controller.signal })
        .then((r) => r.text())
        .then((html) => {
          results.innerHTML = html;
          results.style.opacity = '';
          history.replaceState(null, '', url);
        })
        .catch(() => {});
    };
    live.addEventListener('input', (e) => {
      clearTimeout(timer);
      timer = setTimeout(run, e.target.type === 'search' ? 250 : 0);
    });
    live.addEventListener('change', (e) => {
      if (e.target.type === 'radio' || e.target.tagName === 'SELECT') {
        $$('.chip', live).forEach((c) => c.setAttribute('aria-current', String(!!$('input:checked', c))));
        clearTimeout(timer);
        run();
      }
    });
    live.addEventListener('submit', (e) => { e.preventDefault(); run(); $('input[type=search]', live)?.blur(); });
  }

  /* ---------- Cek ruangan: hitung yang berbeda dari catatan ---------- */
  const opname = $('form[data-opname]');
  if (opname) {
    const counter = $('#diff-count');
    const update = () => {
      let diff = 0;
      $$('[data-opname-row]', opname).forEach((row) => {
        const qty = $('input[type=number]', row);
        const cond = $('input[type=radio]:checked', row);
        const changed = Number(qty.value) !== Number(qty.dataset.system) || cond?.value !== row.dataset.condition;
        row.classList.toggle('changed', changed);
        $('.diff-badge', row).hidden = !changed;
        if (changed) diff++;
      });
      counter.textContent = diff === 0 ? 'Semua sesuai' : `${diff} beda`;
    };
    opname.addEventListener('input', update);
    opname.addEventListener('change', update);
    update();
  }

  /* ---------- Salin teks (daftar belanja) ---------- */
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-copy]');
    if (!btn) return;
    const text = document.getElementById(btn.dataset.copy).value;
    try {
      await navigator.clipboard.writeText(text);
    } catch {
      const ta = document.getElementById(btn.dataset.copy);
      ta.hidden = false; ta.select(); document.execCommand('copy'); ta.hidden = true;
    }
    const old = btn.textContent;
    btn.textContent = '✅ Tersalin';
    setTimeout(() => { btn.textContent = old; }, 1600);
  });

  /* ---------- Bagikan (Web Share API, jatuh ke WhatsApp) ---------- */
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-share]');
    if (!btn || !navigator.share) return;
    e.preventDefault();
    navigator.share({ title: btn.dataset.shareTitle, text: btn.dataset.share, url: btn.dataset.shareUrl }).catch(() => {});
  });

  /* ---------- Scanner QR (BarcodeDetector bawaan Chrome Android) ---------- */
  const scanner = $('#scanner');
  if (scanner) {
    const video = $('video', scanner);
    const status = $('#scan-status');
    const startBtn = $('#scan-start');
    const supported = 'BarcodeDetector' in window && navigator.mediaDevices?.getUserMedia;
    if (!supported) {
      $('#scan-fallback').hidden = false;
      startBtn.hidden = true;
    }
    startBtn?.addEventListener('click', async () => {
      try {
        const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
        video.srcObject = stream;
        await video.play();
        startBtn.hidden = true;
        $$('.frame, .laser', scanner).forEach((el) => { el.hidden = false; });
        status.textContent = 'Arahkan ke label QR…';
        const detector = new BarcodeDetector({ formats: ['qr_code'] });
        const tick = async () => {
          try {
            const codes = await detector.detect(video);
            if (codes.length) {
              navigator.vibrate?.(60);
              status.textContent = 'Ketemu! Membuka…';
              stream.getTracks().forEach((t) => t.stop());
              location.href = scanner.dataset.find + '?kode=' + encodeURIComponent(codes[0].rawValue);
              return;
            }
          } catch { /* frame belum siap */ }
          requestAnimationFrame(tick);
        };
        tick();
      } catch {
        status.textContent = 'Kamera tidak bisa dibuka. Izinkan akses kamera, atau ketik kodenya di bawah.';
        $('#scan-fallback').hidden = false;
      }
    });
  }

  /* ---------- PWA: bisa "Tambahkan ke layar utama" ---------- */
  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
  }
})();
