<?php

namespace App\Enums;

enum ItemType: string
{
    case Aset = 'aset';
    case HabisPakai = 'habis_pakai';

    public function label(): string
    {
        return match ($this) {
            self::Aset => 'Aset / Inventaris',
            self::HabisPakai => 'Habis Pakai',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Aset => 'Kursi, AC, lemari, brankar…',
            self::HabisPakai => 'Tisu, sabun, ATK, galon…',
        };
    }
}
