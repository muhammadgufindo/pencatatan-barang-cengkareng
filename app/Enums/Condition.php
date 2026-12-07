<?php

namespace App\Enums;

enum Condition: string
{
    case Baik = 'baik';
    case RusakRingan = 'rusak_ringan';
    case RusakBerat = 'rusak_berat';
    case Hilang = 'hilang';

    public function label(): string
    {
        return match ($this) {
            self::Baik => 'Baik',
            self::RusakRingan => 'Rusak ringan',
            self::RusakBerat => 'Rusak berat',
            self::Hilang => 'Hilang',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Baik => 'ok',
            self::RusakRingan => 'warn',
            self::RusakBerat, self::Hilang => 'bad',
        };
    }

    public function needsAttention(): bool
    {
        return $this !== self::Baik;
    }
}
