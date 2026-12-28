<?php

namespace App\Models;

use App\Enums\OrganizerStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organizer extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'pic_name',
        'contact_phone',
        'contact_email',
        'midtrans_server_key',
        'midtrans_signature_key',
    ];

    protected $hidden = ['midtrans_server_key', 'midtrans_signature_key'];

    protected function casts(): array
    {
        return [
            'status' => OrganizerStatus::class,
            'midtrans_server_key' => 'encrypted',
            'midtrans_signature_key' => 'encrypted',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function venues(): HasMany
    {
        return $this->hasMany(Venue::class);
    }

    public function concerts(): HasMany
    {
        return $this->hasMany(Concert::class);
    }
}
