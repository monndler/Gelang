<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\SeatStatus;
use App\Models\Order;
use App\Models\Seat;
use App\Models\TicketCategory;
use Illuminate\Support\Facades\DB;

class ExpireOrder
{
    // Melepas kursi dan kuota milik order pending. Aman dipanggil berkali-kali.
    public function handle(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            if ($locked->status !== OrderStatus::Pending) {
                return;
            }

            $counts = $locked->items()->get()->countBy('ticket_category_id')->sortKeys();
            $categories = TicketCategory::whereKey($counts->keys()->all())->orderBy('id')->lockForUpdate()->get();

            Seat::where('order_id', $locked->id)->where('status', SeatStatus::Held)
                ->update(['status' => SeatStatus::Available, 'order_id' => null]);

            foreach ($categories as $category) {
                $category->decrement('reserved', $counts[$category->id]);
            }

            $locked->update(['status' => OrderStatus::Expired]);
        }, 3);
    }
}
