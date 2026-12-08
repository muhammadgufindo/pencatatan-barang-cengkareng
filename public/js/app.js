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
    const clear = $('.attach-clear', box);
    if (clear) clear.hidden = false;
  }

  // Hapus lampiran foto sebelum disimpan.
  document.addEventListener('click', (e) => {
    const clear = e.target.closest('.attach-clear');
    if (!clear) return;
    e.preventDefault();
    const box = clear.closest('.photo-pick');
    $('input[type=file]', box).value = '';
    $('img', box)?.remove();
    box.classList.remove('has-photo');
    clear.hidden = true;
    $('.retake', box).hidden = true;
  });

  // Batas upload server (upload_max_filesize), supaya foto kebesaran ditolak sebelum dikirim.
  const MAX_UPLOAD = Number(document.body.dataset.maxUpload) || 2 * 1024 * 1024;
  const tooBig = (file) => {
    if (file.size <= MAX_UPLOAD) return false;
    alert(`Foto terlalu besar (${(file.size / 1048576).toFixed(1)} MB, maks ${(MAX_UPLOAD / 1048576).toFixed(0)} MB). Coba foto ulang lewat kamera aplikasi.`);
    return true;
  };

  $$('input[type=file][data-compress]').forEach((input) => {
    input.addEventListener('change', async () => {
      const file = input.files[0];
      if (!file) return;
      const small = await compress(file);
      if (tooBig(small)) {
        input.value = '';
        return;
      }
      showPreview(input, small);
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
      if (tooBig(small)) {
        quickCam.value = '';
        return;
      }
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

  /* ---------- Saran nama barang (pengganti <datalist>) ---------- */
  $$('input[data-suggest]').forEach((input) => {
    const box = input.closest('.suggest-wrap').querySelector('.suggest');
    let timer;
    let ctrl;
    const esc = (s) => s.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const close = () => { box.hidden = true; };
    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length < 2) return close();
      timer = setTimeout(async () => {
        ctrl?.abort();
        ctrl = new AbortController();
        const params = new URLSearchParams({ q });
        if (input.dataset.except) params.set('except', input.dataset.except);
        try {
          const list = await (await fetch(`${input.dataset.suggest}?${params}`, { signal: ctrl.signal, headers: { Accept: 'application/json' } })).json();
          if (!list.length) {
            if (input.hasAttribute('data-pick')) {
              box.innerHTML = '<div class="hd">Tidak ada barang yang cocok</div>';
              box.hidden = false;
              return;
            }
            return close();
          }
          if (input.hasAttribute('data-pick')) {
            box.innerHTML = list.map((it, i) => `
              <button type="button" class="opt pick" data-i="${i}">
                <span class="grow"><b>${esc(it.label)}</b><span>${esc(it.meta)}</span></span>
                <span class="small"><b>${it.stock}</b> ${esc(it.unit)}</span>
              </button>`).join('');
            $$('[data-i]', box).forEach((b) => b.addEventListener('click', () => { close(); input.dispatchEvent(new CustomEvent('pick', { detail: list[b.dataset.i] })); }));
            box.hidden = false;
            return;
          }
          box.innerHTML = '<div class="hd">Sudah ada di daftar</div>' + list.map((it) => `
            <div class="opt">
              <span class="grow"><b>${esc(it.label)}</b><span>${esc(it.meta)}</span></span>
              <a href="${esc(it.url)}">Buka</a>
              <a class="dark" href="${esc(it.variant)}">+ Varian</a>
            </div>`).join('');
          box.hidden = false;
        } catch { /* dibatalkan */ }
      }, 200);
    });
    input.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
    document.addEventListener('click', (e) => { if (!e.target.closest('.suggest-wrap')) close(); });
  });

  /* ---------- Form mutasi: field menyesuaikan jenis & barang ---------- */
  const mform = $('form[data-movement-form]');
  if (mform) {
    const code = $('#item-code');
    const search = $('#item-search');
    const picked = $('.picked', mform);
    const picker = $('.picker', mform);
    const qty = $('#qty');
    let item = null;

    const sync = () => {
      const type = $('input[name=type]:checked', mform).value;
      $$('[data-for]', mform).forEach((el) => {
        const on = el.dataset.for.split(' ').includes(type);
        el.hidden = !on;
        $$('input, select, textarea', el).forEach((i) => { i.disabled = !on; });
      });
      $$('label[data-label-keluar], label[data-label-koreksi], label[data-label-pindah], label[data-label-pinjam], label[data-label-kembali]', mform).forEach((l) => {
        const custom = l.dataset['label' + type.charAt(0).toUpperCase() + type.slice(1)];
        if (!l.dataset.base) l.dataset.base = l.innerHTML;
        l.innerHTML = custom || l.dataset.base;
      });
      qty.min = type === 'koreksi' ? 0 : 1;
      qty.max = type === 'keluar' && item ? item.stock : '';
      if (type === 'koreksi' && item) qty.value = item.stock;
      else if (Number(qty.value) < 1) qty.value = 1;
      // Kedaluwarsa hanya relevan untuk barang habis pakai.
      const exp = $('#expires_at', mform)?.closest('.field');
      if (exp && type === 'masuk') {
        exp.hidden = !!item && !item.consumable;
        $('input', exp).disabled = exp.hidden;
      }
      $('#note').required = type === 'koreksi';
      $('#handler').required = type === 'pinjam';
      $('#to_location_id').required = type === 'pindah' || type === 'pinjam';
      // Tidak bisa pindah/pinjam ke ruangan tempat barang sudah berada.
      $$('#to_location_id option', mform).forEach((o) => { o.disabled = ['pindah', 'pinjam'].includes(type) && item && Number(o.value) === item.location_id; });
      const warn = $('#pick-warn');
      const msg = !item ? ''
        : type === 'kembali' && !item.on_loan ? 'Barang ini tidak sedang dipinjam.'
        : type === 'pinjam' && item.on_loan ? 'Barang ini masih dipinjam. Catat "Kembali" dulu.'
        : type === 'keluar' && item.stock === 0 ? 'Stok habis, tidak ada yang bisa dikeluarkan.' : '';
      warn.textContent = msg;
      warn.hidden = !msg;
      $$('button[type=submit]', mform).forEach((b) => { b.disabled = !!msg; });
    };

    const pick = (it) => {
      item = it;
      code.value = it.code;
      $('[data-p=label]', picked).textContent = it.label;
      $('[data-p=meta]', picked).textContent = it.meta;
      $('[data-p=stock]', picked).textContent = it.stock;
      $('[data-p=unit]', picked).textContent = it.unit;
      picked.hidden = false;
      picker.hidden = true;
      sync();
    };
    search.addEventListener('pick', (e) => pick(e.detail));
    $('[data-unpick]', mform).addEventListener('click', () => {
      item = null; code.value = ''; picked.hidden = true; picker.hidden = false; search.value = ''; search.focus(); sync();
    });
    mform.addEventListener('change', (e) => { if (e.target.name === 'type') sync(); });
    mform.addEventListener('submit', (e) => {
      if (!code.value) { e.preventDefault(); e.stopImmediatePropagation(); search.focus(); alert('Pilih barangnya dulu.'); }
    }, true);
    if (picked.dataset.item) pick(JSON.parse(picked.dataset.item));
    sync();
  }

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

  /* ---------- Tab detail barang (posisi tab diingat lewat #data) ---------- */
  $$('[data-tabs]').forEach((bar) => {
    const tabs = $$('[data-tab]', bar);
    const show = (name, remember) => {
      tabs.forEach((t) => {
        const on = t.dataset.tab === name;
        t.setAttribute('aria-selected', on);
        document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
      });
      if (remember) history.replaceState(null, '', name === tabs[0].dataset.tab ? location.pathname + location.search : '#' + name);
    };
    tabs.forEach((t) => t.addEventListener('click', () => show(t.dataset.tab, true)));
    const fromHash = location.hash.slice(1);
    if (tabs.some((t) => t.dataset.tab === fromHash)) show(fromHash, false);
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

  /* ---------- Infinite scroll (gaya feed Instagram) ----------
   * Elemen [data-next] di ujung daftar: saat terlihat, halaman berikutnya diambil dan
   * isinya disisipkan. Tanpa JS tetap jadi tombol "Muat lagi" biasa. */
  const feedObserver = 'IntersectionObserver' in window && new IntersectionObserver((entries) => {
    entries.forEach((entry) => { if (entry.isIntersecting) loadNext(entry.target); });
  }, { rootMargin: '600px 0px' });

  async function loadNext(trigger) {
    if (trigger.classList.contains('loading')) return;
    trigger.classList.add('loading');
    trigger.textContent = 'Memuat…';
    feedObserver?.unobserve(trigger);
    try {
      const html = await (await fetch(trigger.dataset.next, { headers: { 'X-Append': '1' } })).text();
      const tpl = document.createElement('template');
      tpl.innerHTML = html;
      // Judul tanggal yang sama dengan yang terakhir tampil tidak diulang (daftar mutasi).
      const firstDay = tpl.content.querySelector('.day');
      const lastDay = [...trigger.parentElement.querySelectorAll('.day')].pop();
      if (firstDay && lastDay && firstDay.textContent === lastDay.textContent) firstDay.remove();
      trigger.replaceWith(tpl.content);
      watchFeed();
    } catch {
      trigger.classList.remove('loading');
      trigger.textContent = 'Muat lagi';
    }
  }

  function watchFeed() {
    $$('[data-next]').forEach((el) => {
      if (el.dataset.watched) return;
      el.dataset.watched = '1';
      el.addEventListener('click', (e) => { e.preventDefault(); loadNext(el); });
      feedObserver?.observe(el);
    });
  }
  watchFeed();
  // Hasil pencarian live juga bisa punya pemicu baru.
  new MutationObserver(watchFeed).observe(document.body, { childList: true, subtree: true });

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

  /* ---------- Scanner QR & barcode ----------
   * 1) Kamera live (hanya HTTPS/localhost). Pembaca: BarcodeDetector bawaan browser, atau ZXing (lokal) bila tidak ada.
   * 2) "Foto label": potret pakai kamera HP biasa, kode dibaca dari foto. Jalan di http & iPhone.
   * 3) Ketik kode.
   */
  const SCAN_FORMATS = ['qr_code', 'ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39'];
  const canLive = window.isSecureContext && !!navigator.mediaDevices?.getUserMedia;
  let decoderPromise;

  function loadZXing() {
    return new Promise((resolve, reject) => {
      if (window.ZXing) return resolve(window.ZXing);
      const s = document.createElement('script');
      s.src = '/js/vendor/zxing.min.js';
      s.onload = () => resolve(window.ZXing);
      s.onerror = reject;
      document.head.append(s);
    });
  }

  // Mengembalikan fungsi decode(sumber) → teks kode atau null. Sumber: <video>, <img>, atau ImageBitmap.
  function getDecoder() {
    return decoderPromise ??= (async () => {
      if ('BarcodeDetector' in window) {
        try {
          const supported = await BarcodeDetector.getSupportedFormats();
          const formats = SCAN_FORMATS.filter((f) => supported.includes(f));
          if (formats.includes('qr_code')) {
            const detector = new BarcodeDetector({ formats });
            return async (src) => (await detector.detect(src))[0]?.rawValue ?? null;
          }
        } catch { /* lanjut ke ZXing */ }
      }
      const Z = await loadZXing();
      const hints = new Map();
      hints.set(Z.DecodeHintType.POSSIBLE_FORMATS, [Z.BarcodeFormat.QR_CODE, Z.BarcodeFormat.EAN_13, Z.BarcodeFormat.EAN_8, Z.BarcodeFormat.UPC_A, Z.BarcodeFormat.UPC_E, Z.BarcodeFormat.CODE_128, Z.BarcodeFormat.CODE_39]);
      hints.set(Z.DecodeHintType.TRY_HARDER, true);
      const reader = new Z.MultiFormatReader();
      reader.setHints(hints);
      const canvas = document.createElement('canvas');
      const ctx = canvas.getContext('2d', { willReadFrequently: true });
      return async (src) => {
        const w = src.videoWidth || src.naturalWidth || src.width;
        const h = src.videoHeight || src.naturalHeight || src.height;
        if (!w || !h) return null;
        const scale = Math.min(1, 1600 / Math.max(w, h));
        canvas.width = Math.round(w * scale);
        canvas.height = Math.round(h * scale);
        ctx.drawImage(src, 0, 0, canvas.width, canvas.height);
        try {
          return reader.decode(new Z.BinaryBitmap(new Z.HybridBinarizer(new Z.HTMLCanvasElementLuminanceSource(canvas)))).getText();
        } catch {
          return null;
        }
      };
    })();
  }

  async function decodeFile(file) {
    const decode = await getDecoder();
    const img = new Image();
    img.src = URL.createObjectURL(file);
    await img.decode();
    const text = await decode(img);
    URL.revokeObjectURL(img.src);
    return text;
  }

  // Satu komponen [data-scanner]; onCode dipanggil sekali saat kode terbaca.
  function setupScanner(root, onCode) {
    const box = $('.scanner', root);
    const video = $('video', root);
    const status = $('[data-scan-status]', root);
    const liveBtn = $('[data-scan-live]', root);
    const photo = $('[data-scan-photo]', root);
    const hint = status.textContent;
    let stream = null;
    let done = false;

    const say = (msg) => { status.textContent = msg; };
    const stop = () => {
      stream?.getTracks().forEach((t) => t.stop());
      stream = null;
      video.srcObject = null;
      box.classList.remove('live');
      $$('.frame, .laser', box).forEach((el) => { el.hidden = true; });
    };
    const found = (code) => {
      if (done) return;
      done = true;
      navigator.vibrate?.(60);
      stop();
      say('Terbaca: ' + code);
      onCode(code, () => { done = false; say(hint); });
    };

    const start = async () => {
      if (!canLive) {
        noLive();
        say('Ketuk "Foto label" lalu potret QR atau barcode-nya.');
        return;
      }
      done = false;
      try {
        say('Menyalakan kamera…');
        const decode = await getDecoder();
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment', width: { ideal: 1280 } }, audio: false });
        video.srcObject = stream;
        await video.play();
        box.classList.add('live');
        $$('.frame, .laser', box).forEach((el) => { el.hidden = false; });
        say(hint);
        let last = 0;
        const tick = async (t) => {
          if (!stream || done) return;
          if (t - last > 180) { // ±5x per detik cukup, hemat baterai
            last = t;
            const code = await decode(video);
            if (code) return found(code);
          }
          requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
      } catch {
        stop();
        noLive();
        say('Kamera tidak bisa dibuka. Pakai "Foto label" atau ketik kodenya.');
      }
    };
    // Kamera live tidak tersedia: kecilkan kotak hitam, jadikan "Foto label" tombol utama.
    function noLive() {
      root.classList.add('no-live');
      liveBtn.classList.remove('dark');
      photo.closest('.btn').classList.add('dark');
    }

    liveBtn.addEventListener('click', start);
    photo.addEventListener('change', async () => {
      const file = photo.files[0];
      photo.value = '';
      if (!file) return;
      stop();
      say('Membaca foto…');
      try {
        const code = await decodeFile(file);
        if (code) found(code);
        else say('Kode tidak terbaca. Foto lebih dekat & terang, atau ketik kodenya.');
      } catch {
        say('Foto tidak bisa dibaca. Coba lagi atau ketik kodenya.');
      }
    });
    if (!canLive) { liveBtn.hidden = true; noLive(); }

    return { start, stop };
  }

  // Halaman Scan: kamera langsung menyala, hasil dicari ke server.
  const scanPage = $('#scan-page');
  if (scanPage) {
    const scanner = setupScanner($('[data-scanner]', scanPage), (code) => {
      location.href = scanPage.dataset.find + '?kode=' + encodeURIComponent(code);
    });
    const result = $('dialog[data-scan-result]');
    if (result) {
      // Popup hasil scan terbuka: kamera baru menyala lagi setelah popup ditutup.
      const qty = $('#scan-qty', result);
      const sync = () => {
        const picked = $('input[name="type"]:checked', result);
        qty.max = picked?.dataset.max ?? '';
        if (qty.max !== '' && Number(qty.value) > Number(qty.max)) qty.value = qty.max;
        $$('[data-scan-only]', result).forEach((el) => {
          el.hidden = el.disabled = el.dataset.scanOnly !== picked?.value;
        });
      };
      $$('input[name="type"]', result).forEach((r) => r.addEventListener('change', sync));
      sync();
      result.focus(); // jangan sorot tombol tutup saat popup muncul sendiri
      result.addEventListener('close', () => {
        history.replaceState(null, '', scanPage.dataset.find);
        scanner.start();
      });
    } else {
      scanner.start();
    }
  }

  // Dialog scan di form: barcode kemasan (isi input) atau pilih barang (cari ke server).
  $$('dialog[data-scan-into]').forEach((dialog) => {
    const input = document.getElementById(dialog.dataset.scanInto);
    const scanner = setupScanner($('[data-scanner]', dialog), async (code, retry) => {
      if (dialog.dataset.scanLookup) {
        const res = await fetch(`${dialog.dataset.scanLookup}?kode=${encodeURIComponent(code)}`, { headers: { Accept: 'application/json' } });
        if (!res.ok) {
          $('[data-scan-status]', dialog).textContent = `Kode "${code}" tidak ditemukan di daftar barang.`;
          setTimeout(retry, 2500);
          return;
        }
        input.dispatchEvent(new CustomEvent('pick', { detail: await res.json() }));
      } else {
        // Kolom barcode kemasan: tolak label Jepret sendiri supaya tidak tertukar.
        const own = code.match(/\/barang\/(BRG-\d+)/i) || code.match(/^(BRG-?\d+)$/i);
        if (own) {
          $('[data-scan-status]', dialog).textContent = `Ini label ${own[1].toUpperCase()}, bukan barcode kemasan. Scan barcode di bungkusnya.`;
          setTimeout(retry, 2500);
          return;
        }
        input.value = code;
        input.dispatchEvent(new Event('input', { bubbles: true }));
      }
      dialog.close();
    });
    new MutationObserver(() => (dialog.open ? scanner.start() : scanner.stop()))
      .observe(dialog, { attributes: true, attributeFilter: ['open'] });
  });

  /* ---------- Notifikasi real-time (SSE) + bunyi ---------- */
  let audioCtx;
  // Browser baru mengizinkan suara setelah ada sentuhan/klik pertama.
  const unlockAudio = () => {
    audioCtx ??= new (window.AudioContext || window.webkitAudioContext)();
    if (audioCtx.state === 'suspended') audioCtx.resume();
  };
  ['pointerdown', 'keydown'].forEach((ev) => document.addEventListener(ev, unlockAudio, { once: true, capture: true }));

  // "Ding-dong" dua nada dari Web Audio, tanpa file suara.
  function chime(urgent) {
    if (!audioCtx || audioCtx.state !== 'running') return;
    const notes = urgent ? [880, 660, 880] : [784, 1047];
    notes.forEach((f, i) => {
      const t = audioCtx.currentTime + i * 0.18;
      const osc = audioCtx.createOscillator();
      const gain = audioCtx.createGain();
      osc.type = 'sine';
      osc.frequency.value = f;
      gain.gain.setValueAtTime(0.0001, t);
      gain.gain.exponentialRampToValueAtTime(0.28, t + 0.02);
      gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.35);
      osc.connect(gain).connect(audioCtx.destination);
      osc.start(t);
      osc.stop(t + 0.4);
    });
  }

  function notify(alert) {
    let stack = $('.notify-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.className = 'notify-stack';
      stack.setAttribute('role', 'status');
      document.body.append(stack);
    }
    const el = document.createElement('a');
    el.className = `notify ${alert.tone}`;
    el.href = alert.url;
    el.innerHTML = '<b></b><span></span><button type="button" aria-label="Tutup">×</button>';
    el.querySelector('b').textContent = alert.title;
    el.querySelector('span').textContent = alert.body;
    el.querySelector('button').addEventListener('click', (e) => { e.preventDefault(); el.remove(); });
    stack.prepend(el);
    setTimeout(() => el.remove(), 12000);
    chime(alert.tone === 'bad');
    navigator.vibrate?.(alert.tone === 'bad' ? [120, 80, 120] : 90);
    if ('Notification' in window && Notification.permission === 'granted' && document.hidden) {
      const n = new Notification(alert.title, { body: alert.body, icon: '/icon-192.png', tag: 'stok-' + alert.id });
      n.onclick = () => { window.focus(); location.href = alert.url; };
    }
  }

  if (document.body.dataset.notify && 'EventSource' in window) {
    const url = `${document.body.dataset.notify}?since=${document.body.dataset.notifySince}`;
    const source = new EventSource(url);
    source.addEventListener('stok', (e) => {
      notify(JSON.parse(e.data));
      // Angka di lonceng ikut bertambah tanpa reload.
      $$('[data-unread]').forEach((b) => {
        const n = (parseInt(b.textContent, 10) || 0) + 1;
        b.textContent = n > 9 ? '9+' : n;
        b.hidden = false;
      });
    });
    window.addEventListener('pagehide', () => source.close());
  }

  // Tombol di menu Lainnya: izinkan notifikasi sistem & tes bunyi.
  $('#notify-enable')?.addEventListener('click', async (e) => {
    unlockAudio();
    const status = $('#notify-status');
    if (!('Notification' in window)) { status.textContent = 'Browser ini tidak mendukung notifikasi sistem. Bunyi tetap aktif.'; }
    else {
      const p = await Notification.requestPermission();
      status.textContent = p === 'granted' ? 'Notifikasi aktif.' : 'Notifikasi diblokir browser. Bunyi tetap aktif selama aplikasi terbuka.';
    }
    notify({ id: 0, title: 'Tes notifikasi', body: 'Begini bunyinya saat stok habis atau menipis.', tone: 'bad', url: '#' });
    e.target.blur();
  });

  /* ---------- PWA: bisa "Tambahkan ke layar utama" ---------- */
  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
  }
})();
