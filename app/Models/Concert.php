<?php

namespace App\Models;

use App\Enums\ConcertStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Concert extends Model
{
    protected $fillable = [
        'organizer_id',
        'venue_id',
        'title',
        'slug',
        'artist',
        'description',
        'lineup',
        'terms',
        'poster_path',
        'doors_open_at',
        'starts_at',
        'sales_start_at',
        'sales_end_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'lineup' => 'array',
            'doors_open_at' => 'datetime',
            'starts_at' => 'datetime',
            'sales_start_at' => 'datetime',
            'sales_end_at' => 'datetime',
            'status' => ConcertStatus::class,
        ];
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(Organizer::class);
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(TicketCategory::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function gateStaff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'gate_assignments')->withTimestamps();
    }
}
