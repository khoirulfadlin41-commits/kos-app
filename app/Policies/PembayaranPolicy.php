<?php

namespace App\Policies;

use App\Models\Pembayaran;
use App\Models\User;

class PembayaranPolicy
{
    public function view(User $user, Pembayaran $pembayaran): bool
    {
        return $user->isAdmin()
            || $pembayaran->tagihan?->penghuni?->user_id === $user->id;
    }
}