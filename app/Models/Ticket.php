<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    protected $fillable = [
        'order_item_id',
        'qr_token',
        'code',
        'redeemed_at',
        'redeemed_by',
        'voided_at',
    ];

    protected $hidden = ['qr_token'];

    protected function casts(): array
    {
        return [
            'redeemed_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function redeemer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'redeemed_by');
    }
}
