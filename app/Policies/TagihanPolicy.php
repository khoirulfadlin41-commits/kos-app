<?php

namespace App\Policies;

use App\Models\Tagihan;
use App\Models\User;

class TagihanPolicy
{
    /** Admin boleh melihat semua; penghuni hanya tagihan miliknya sendiri. */
    public function view(User $user, Tagihan $tagihan): bool
    {
        return $user->isAdmin()
            || $tagihan->penghuni?->user_id === $user->id;
    }
}