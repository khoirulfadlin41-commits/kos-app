<?php

namespace App\Policies;

use App\Models\Penghuni;
use App\Models\User;

class PenghuniPolicy
{
    public function view(User $user, Penghuni $penghuni): bool
    {
        return $user->isAdmin() || $penghuni->user_id === $user->id;
    }
}