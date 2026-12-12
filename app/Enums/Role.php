<?php

namespace App\Enums;

enum Role: string
{
    case ADMIN = 'admin';
    case PENGHUNI = 'penghuni';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Admin / Pemilik',
            self::PENGHUNI => 'Penghuni',
        };
    }
}