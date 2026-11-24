<?php

namespace App\Enums;

enum TipeKamar: string
{
    case STANDAR = 'standar';
    case VIP = 'vip';

    public function label(): string
    {
        return match ($this) {
            self::STANDAR => 'Standar',
            self::VIP => 'VIP',
        };
    }
}