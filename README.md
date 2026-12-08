# 📷 Jepret — Inventaris & Stok Bagian Rumah Tangga

> **Foto barangnya, beres catatannya.**
> Pengganti alur lama *foto → Google Drive → ketik ulang di spreadsheet*: cukup satu aplikasi di HP.

Dibuat untuk tes "Pembuatan App dengan AI" RSUD Cengkareng. Stack: **Laravel 13 · PHP 8.3 · MySQL 8**.

**Demo online: https://jepret.anaverse.biz.id** — tekan "Coba sebagai Petugas". Data demo kembali ke kondisi awal setiap hari pukul 00.05 WIB.
Tanpa npm, tanpa Vite, tanpa CDN: CSS & JS ditulis tangan, font di-host sendiri. Jadi aplikasi tetap jalan di jaringan internal RS yang tidak punya internet.

---

## 🚀 Coba dalam 1 menit

Butuh: **PHP 8.3+**, **Composer**, dan **MySQL 8** (atau MariaDB). Tidak perlu Node/npm.

```bash
git clone https://github.com/muhammadgufindo/pencatatan-barang-cengkareng.git
cd pencatatan-barang-cengkareng
cp .env.example .env          # sesuaikan DB_USERNAME / DB_PASSWORD
mysql -uroot -p -e "CREATE DATABASE inventaris_rt"
composer setup                # install + key + migrate:fresh --seed (data demo)
php artisan serve --host=0.0.0.0 --no-reload   # atau: composer dev
```

`--no-reload` membuat server memakai beberapa worker (`PHP_CLI_SERVER_WORKERS`), dibutuhkan karena notifikasi real-time (SSE) memakai koneksi yang terus terbuka.

Buka **http://localhost:8000**, lalu tekan **"Coba sebagai Petugas"**.

Ingin mencoba dari HP? Sambungkan HP ke Wi-Fi yang sama, lalu buka `http://IP-LAPTOP:8000`.

### Akun demo

| Peran | Email | Sandi | Bisa |
|---|---|---|---|
| Petugas | `petugas@rt.test` | `password` | catat, ambil/masukkan stok, pinjam, cek ruangan |
| Kepala Bagian (admin) | `admin@rt.test` | `password` | + hapus barang, kelola ruangan/kategori/petugas |

Di halaman masuk ada tombol **"Coba sebagai …"**, jadi tidak perlu mengetik, dan di menu *Lainnya* ada tombol ganti peran. Keduanya dimatikan dengan `APP_DEMO=false`.

---

## ✨ Fitur

**Mencatat barang (inti masalah)**
- **Satu tap → kamera.** Tombol **Barang baru** (di halaman Barang dan tombol + di Beranda) langsung membuka kamera belakang HP. Setelah foto diambil, form terbuka dengan foto sudah terpasang.
- **Foto dikecilkan di HP** (±1400 px JPEG) sebelum diunggah: hemat kuota dan cepat di sinyal lemah.
- **"Simpan & jepret lagi"** untuk mencatat banyak barang beruntun. Ruangan & kategori terakhir diingat otomatis.
- **Ukuran & merek/model** (mis. sarung tangan S/M/L). Tiap varian punya stok sendiri. Tombol **"+ Varian lain"** menyalin data barang, jadi tinggal ganti ukurannya.
- **Kode & label QR** otomatis (`BRG-0001`). Label bisa dicetak per barang atau satu lembar A4 per ruangan. QR berisi link, jadi **kamera HP biasa pun bisa men-scan**.

**Stok (barang habis pakai)**
- Tombol besar **− Keluar / + Masuk** dengan stepper. Barang keluar mencatat *untuk ruangan apa* dan *diterima siapa*.
- Stok tidak bisa minus (dikunci per baris saat dua petugas mencatat bersamaan).
- **Batas minimum** → otomatis masuk **Daftar Belanja**, dengan saran jumlah. Daftar bisa dikirim ke **WhatsApp**, disalin, atau dicetak.

**Pelacakan barang (ke mana barangnya?)**
- **Pindah ruangan** (permanen) dan **Pinjamkan** (sementara, ada nama peminjam & batas kembali). Saat dikembalikan, barang otomatis kembali ke ruangan asal.
- **Jejak lokasi**: rute perjalanan barang, mis. `IGD → Bengkel IPSRS → IGD → Rawat Inap Melati`.
- Beranda menampilkan barang **sedang dipinjam** dan yang **telat kembali**.
- **Kondisi**: baik / rusak ringan / rusak berat / hilang, lengkap dengan catatan dan foto kerusakan.
- Semua perubahan tercatat di **riwayat** (siapa, kapan, foto bukti).

**Cek ruangan (stock opname versi sederhana)**
- Keliling ruangan, cocokkan barang. Yang sesuai dibiarkan; cukup ubah yang beda. Aplikasi menghitung selisihnya dan mencatatnya.
- Ruangan yang belum dicek lebih dari 30 hari muncul di beranda.

**Laporan**
- Ringkasan bulanan, grafik masuk vs keluar 6 bulan, barang paling banyak dipakai, pemakaian per ruangan, dan kondisi barang. Grafik dibuat dengan CSS saja.
- **Unduh CSV untuk Excel** (daftar barang & riwayat per bulan). Halaman laporan bisa dicetak/PDF.
- **Impor dari spreadsheet lama** (CSV, dengan template). Kategori & ruangan yang belum ada dibuat otomatis, supaya pindahan data hari pertama cepat.

**Lain-lain**
- **PWA**: bisa *Tambahkan ke layar utama*, terbuka seperti aplikasi.
- **Scan** (tombol tengah navigasi, aksi harian paling sering): kamera langsung menyala (BarcodeDetector, cadangan ZXing), bisa juga "Foto label" atau ketik kode. Begitu kode terbaca muncul popup barang: pilih **Keluar/Masuk**, atur jumlah, Simpan, lalu kamera menyala lagi untuk barang berikutnya. Pindah, pinjam, kondisi, dan detail ada di popup yang sama.
- **Lonceng notifikasi** di Beranda: stok habis atau menipis langsung muncul (SSE) dengan bunyi, angka di lonceng bertambah tanpa reload, dan riwayat 30 hari tersimpan di halaman Notifikasi (status dibaca per petugas).
- Foto disimpan di disk **privat** dan hanya bisa dibuka setelah login (data aset rumah sakit tidak terbuka untuk umum). Tidak perlu `storage:link`.
- Seluruh antarmuka berbahasa Indonesia, termasuk pesan validasi.

---

## 🧭 Prinsip desain "tanpa buku panduan"

Referensi visual diambil dari Pinterest (UI aplikasi inventaris & tracking): latar netral, tombol utama hitam, angka besar, ikon garis tipis, tanpa emoji, teks seminimal mungkin.

1. **Satu tombol utama per layar**, berukuran besar (≥ 52 px) untuk jempol.
2. **Pilih, bukan ketik**: kategori, satuan, dan kondisi berupa chip; jumlah memakai tombol − / +.
3. **Bahasa sehari-hari**: "Keluar", "Pinjamkan", "Cek ruangan", bukan "Mutasi" atau "Stock Opname".
4. **Data hanya berubah lewat aksi yang tercatat**. Form "Ubah" tidak bisa mengganti stok/lokasi diam-diam, supaya riwayat selalu bisa dipercaya.

---

## 🧪 Pengujian

```bash
php artisan test            # 12 feature test (SQLite in-memory, cepat)
```

Test yang sama juga sudah dijalankan di **MySQL 8.4** dan **MariaDB 11.7** (lihat `PENGERJAAN.txt`). Yang diuji: login demo, jepret + foto, stok tidak bisa minus, pinjam/kembali + jejak lokasi, cek ruangan, varian, impor CSV, ekspor & label QR, scan kode, hak akses admin, dan pencarian live.

## 🗂️ Struktur singkat

```
app/Enums/            ItemType, Condition, MovementType, Role
app/Models/Item.php   record(): satu-satunya pintu perubahan stok/lokasi/kondisi (transaksi + lockForUpdate)
app/Http/Controllers/ Item, Movement, Opname, Report, Label, Scan, ShoppingList, …
resources/views/      Blade, mobile first
public/css/app.css    seluruh gaya (tanpa build step)
public/js/app.js      kompres foto, kamera 1-tap, stepper, bottom sheet, live search, scanner
database/seeders/     data demo RS dengan riwayat ±5 bulan
```

Dependensi tambahan hanya dua: `bacon/bacon-qr-code` (QR SVG di server) dan ZXing (`public/js/vendor/zxing.min.js`, Apache-2.0) yang hanya dimuat bila browser tidak punya pembaca barcode bawaan.

## 🚢 Deploy & CI/CD

```
push ke main → GitHub Actions: Pint + test (SQLite & MySQL 8.4) → build image → ghcr.io
             → server (anaverse-1, di balik Tailscale) menarik image tiap menit via deploy/cd-agent.py
             → docker compose up --wait → health check /up → rollback otomatis bila gagal
publik: Cloudflare Tunnel → 127.0.0.1:8390
```

- `Dockerfile`: FrankenPHP (web server + PHP 8.3 dalam satu proses).
- `deploy/compose.production.yaml`: app dibatasi 320 MB, MySQL 8.4 di-tuning hemat dan dibatasi 384 MB. Pemakaian nyata ±40 MB dan ±140 MB. Jaringan terisolasi, port hanya di 127.0.0.1.
- Menjalankan di laptop **tidak perlu Docker** (lihat bagian atas).
