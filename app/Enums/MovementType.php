<?php

namespace App\Enums;

enum MovementType: string
{
    case Baru = 'baru';
    case Masuk = 'masuk';
    case Keluar = 'keluar';
    case Pindah = 'pindah';
    case Kondisi = 'kondisi';
    case Opname = 'opname';
    case Pinjam = 'pinjam';
    case Kembali = 'kembali';
    case Koreksi = 'koreksi';

    public function label(): string
    {
        return match ($this) {
            self::Baru => 'Didaftarkan',
            self::Masuk => 'Masuk',
            self::Keluar => 'Keluar',
            self::Pindah => 'Pindah',
            self::Kondisi => 'Kondisi',
            self::Opname => 'Cek ruangan',
            self::Pinjam => 'Dipinjam',
            self::Kembali => 'Dikembalikan',
            self::Koreksi => 'Koreksi',
        };
    }

    /** Jenis yang mengubah posisi barang, dipakai untuk menggambar jejak lokasi. */
    public function movesLocation(): bool
    {
        return in_array($this, [self::Baru, self::Pindah, self::Pinjam, self::Kembali], true);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Baru => 'new',
            self::Masuk => 'in',
            self::Keluar => 'out',
            self::Pindah => 'truck',
            self::Kondisi => 'wrench',
            self::Opname => 'check-list',
            self::Pinjam => 'loan',
            self::Kembali => 'return',
            self::Koreksi => 'adjust',
        };
    }
}
