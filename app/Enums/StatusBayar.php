<?php

namespace App\Enums;

enum StatusBayar: string
{
    case BELUM_BAYAR = 'belum_bayar';
    case LUNAS = 'lunas';
    case TERLAMBAT = 'terlambat';

    public function label(): string
    {
        return match ($this) {
            self::BELUM_BAYAR => 'Belum Bayar',
            self::LUNAS => 'Lunas',
            self::TERLAMBAT => 'Terlambat',
        };
    }
}