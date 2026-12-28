<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    // Pembeli melihat pesanannya sendiri
    public function view(User $user, Order $order): bool
    {
        return $order->user_id === $user->id;
    }

    // Panitia mengelola pesanan konsernya sendiri
    public function manage(User $user, Order $order): bool
    {
        return $user->can('update', $order->concert->organizer);
    }
}
