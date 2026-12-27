<?php

namespace App\Policies;

use App\Models\Concert;
use App\Models\User;

class ConcertPolicy
{
    // Hak mengelola konser mengikuti hak atas penyelenggaranya
    public function manage(User $user, Concert $concert): bool
    {
        return $user->can('update', $concert->organizer);
    }
}
