# 📷 Jepret — Inventaris & Stok Bagian Rumah Tangga

> **Foto barangnya, beres catatannya.**
> Pengganti alur lama *foto → Google Drive → ketik ulang di spreadsheet*: cukup satu aplikasi di HP.

Dibuat untuk tes "Pembuatan App dengan AI" RSUD. Stack: **Laravel 13 · PHP 8.3 · MySQL 8**.
Tanpa npm, tanpa Vite, tanpa CDN: CSS & JS ditulis tangan, font di-host sendiri. Jadi aplikasi tetap jalan di jaringan internal RS yang tidak punya internet.

---

## 🚀 Coba dalam 1 menit

### Opsi A — Docker (paling gampang)

```bash
git clone https://github.com/muhammadgufindo/inventaris-rt.git
cd inventaris-rt
docker compose up --build
```

Buka **http://localhost:8000**, lalu tekan **"Masuk sebagai Petugas"**. Database MySQL 8.4 dan data demo terisi otomatis.

### Opsi B — Tanpa Docker (PHP 8.3 + MySQL)

```bash
git clone https://github.com/muhammadgufindo/inventaris-rt.git
cd inventaris-rt
cp .env.example .env          # sesuaikan DB_USERNAME / DB_PASSWORD
mysql -uroot -e "CREATE DATABASE inventaris_rt"
composer setup                # install + key + migrate:fresh --seed
php artisan serve --host=0.0.0.0
```

Ingin mencoba dari HP? Sambungkan HP ke Wi-Fi yang sama, lalu buka `http://IP-LAPTOP:8000`.

### Akun demo

| Peran | Email | Sandi | Bisa |
|---|---|---|---|
| Petugas | `petugas@rt.test` | `password` | catat, ambil/masukkan stok, pinjam, cek ruangan |
| Kepala RT (admin) | `admin@rt.test` | `password` | + hapus barang, kelola ruangan/kategori/petugas |

Di halaman masuk juga ada tombol **"Masuk sebagai …"**, jadi tidak perlu mengetik. Tombol ini dimatikan dengan `APP_DEMO=false`.

---

## ✨ Fitur

**Mencatat barang (inti masalah)**
- **Satu tap → kamera.** Tombol *Jepret* di tengah navigasi langsung membuka kamera belakang HP. Setelah foto diambil, form terbuka dengan foto sudah terpasang.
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
- Scanner QR di dalam aplikasi (BarcodeDetector bawaan Chrome Android). Kalau browser belum mendukung, ada petunjuk memakai kamera bawaan + input kode manual.
- Foto disimpan di disk **privat** dan hanya bisa dibuka setelah login (data aset rumah sakit tidak terbuka untuk umum). Tidak perlu `storage:link`.
- Seluruh antarmuka berbahasa Indonesia, termasuk pesan validasi.

---

## 🧭 Prinsip desain "tanpa buku panduan"

1. **Satu tombol utama per layar**, berukuran besar (≥ 52 px) untuk jempol.
2. **Pilih, bukan ketik**: kategori, satuan, dan kondisi berupa chip; jumlah memakai tombol − / +.
3. **Bahasa sehari-hari**: "Keluar", "Pinjamkan", "Cek ruangan", bukan "Mutasi" atau "Stock Opname".
4. **Data hanya berubah lewat aksi yang tercatat**. Form "Ubah" tidak bisa mengganti stok/lokasi diam-diam, supaya riwayat selalu bisa dipercaya.

---

## 🧪 Pengujian

```bash
php artisan test            # 11 feature test (SQLite in-memory, cepat)
```

Test yang sama juga sudah dijalankan di **MySQL 8.4** (lihat `PENGERJAAN.txt`). Yang diuji: login demo, jepret + foto, stok tidak bisa minus, pinjam/kembali + jejak lokasi, cek ruangan, varian, impor CSV, ekspor & label QR, scan kode, hak akses admin, dan pencarian live.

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

Dependensi tambahan hanya satu: `bacon/bacon-qr-code` untuk membuat QR SVG di server.
