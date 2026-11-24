<?php

namespace App\Enums;

enum StatusKamar: string
{
    case TERSEDIA = 'tersedia';
    case TERISI = 'terisi';
    case PERBAIKAN = 'perbaikan';

    public function label(): string
    {
        return match ($this) {
            self::TERSEDIA => 'Tersedia',
            self::TERISI => 'Terisi',
            self::PERBAIKAN => 'Dalam Perbaikan',
        };
    }
}