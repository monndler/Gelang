<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venue extends Model
{
    protected $fillable = [
        'organizer_id',
        'name',
        'address',
        'city',
        'latitude',
        'longitude',
        'timezone',
    ];

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(Organizer::class);
    }

    public function concerts(): HasMany
    {
        return $this->hasMany(Concert::class);
    }
}
