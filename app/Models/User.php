<?php

namespace App\Models;

use App\Enums\OrganizerRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
        ];
    }

    public function organizers(): BelongsToMany
    {
        return $this->belongsToMany(Organizer::class)->withPivot('role')->withTimestamps();
    }

    // Satu akun hanya mengelola satu penyelenggara
    public function managedOrganizer(): ?Organizer
    {
        return $this->organizers()->wherePivot('role', OrganizerRole::Admin->value)->first();
    }
}
