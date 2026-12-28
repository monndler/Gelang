<?php

namespace App\Actions;

use App\Enums\CategoryType;
use App\Enums\ConcertStatus;
use App\Enums\OrderStatus;
use App\Enums\SeatStatus;
use App\Jobs\SendTicketEmail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Seat;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MarkOrderPaid
{
    public function __construct(private ExpireOrder $expire) {}

    public function handle(Order $order): void
    {
        DB::transaction(function () use ($order) {
            User::whereKey($order->user_id)->lockForUpdate()->first();
            $order = Order::lockForUpdate()->findOrFail($order->id);

            // Notifikasi ganda: tidak ada yang diubah
            if (in_array($order->status, [OrderStatus::Paid, OrderStatus::NeedsRefund, OrderStatus::Refunded], true)) {
                return;
            }

            // Lepas tahanan dulu, lalu ambil stok dengan cara yang sama untuk bayar tepat waktu maupun terlambat
            $this->expire->handle($order);
            $order->refresh();

            $items = $order->items()->get();
            $counts = $items->countBy('ticket_category_id')->sortKeys();
            $categories = TicketCategory::whereKey($counts->keys()->all())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $seatIds = $items->pluck('seat_id')->filter()->values();
            $seats = Seat::whereKey($seatIds->all())->orderBy('id')->lockForUpdate()->get();

            $owned = OrderItem::whereHas('order', fn ($q) => $q->where('user_id', $order->user_id)
                ->where('concert_id', $order->concert_id)->where('status', OrderStatus::Paid))->count();

            $available = $order->concert->status === ConcertStatus::Published
                && $owned + $items->count() <= CreateOrder::MAX_TICKETS
                && $seats->every(fn (Seat $s) => $s->status === SeatStatus::Available)
                && $categories->every(fn (TicketCategory $c) => $c->type === CategoryType::Seated
                    || $c->quota - $c->reserved - $c->sold >= $counts[$c->id]);

            if (! $available) {
                $order->update(['status' => OrderStatus::NeedsRefund, 'paid_at' => now()]);

                return;
            }

            Seat::whereKey($seats->modelKeys())->update(['status' => SeatStatus::Sold, 'order_id' => $order->id]);
            foreach ($categories as $category) {
                $category->increment('sold', $counts[$category->id]);
            }
            foreach ($items as $item) {
                $item->ticket()->create(['qr_token' => Str::random(40), 'code' => $this->ticketCode()]);
            }
            $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
            SendTicketEmail::dispatch($order)->afterCommit();
        }, 3);
    }

    // 8 karakter tanpa huruf dan angka yang mirip (0, O, 1, I, L)
    private function ticketCode(): string
    {
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        do {
            $raw = collect(range(1, 8))->map(fn () => $alphabet[random_int(0, strlen($alphabet) - 1)])->join('');
            $code = substr($raw, 0, 4).'-'.substr($raw, 4);
        } while (Ticket::where('code', $code)->exists());

        return $code;
    }
}
