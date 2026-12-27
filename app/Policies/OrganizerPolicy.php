<?php

namespace App\Policies;

use App\Enums\OrganizerRole;
use App\Enums\OrganizerStatus;
use App\Models\Organizer;
use App\Models\User;

class OrganizerPolicy
{
    public function update(User $user, Organizer $organizer): bool
    {
        return $organizer->status !== OrganizerStatus::Disabled
            && $organizer->users()->whereKey($user->id)->wherePivot('role', OrganizerRole::Admin->value)->exists();
    }
}
