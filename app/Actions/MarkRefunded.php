<?php

namespace App\Actions;

use App\Enums\ConcertStatus;
use App\Enums\OrderStatus;
use App\Enums\SeatStatus;
use App\Models\Order;
use App\Models\Seat;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Uangnya dikirim panitia di luar sistem, di sini hanya dicatat
class MarkRefunded
{
    public function handle(Order $order, User $by, ?string $note): void
    {
        DB::transaction(function () use ($order, $by, $note) {
            // Baris yang sama dikunci saat tiket ditukar di gate
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if ($problem = $this->problem($order)) {
                throw ValidationException::withMessages(['refund' => $problem]);
            }

            if ($order->status === OrderStatus::Paid) {
                $this->voidTickets($order);
            }

            $order->refund()->create([
                'amount' => $order->total,
                'note' => $note,
                'refunded_by' => $by->id,
                'refunded_at' => now(),
            ]);
            $order->update(['status' => OrderStatus::Refunded]);
        }, 3);
    }

    // null berarti boleh di-refund
    public function problem(Order $order): ?string
    {
        if ($order->status === OrderStatus::NeedsRefund) {
            return null;
        }
        if ($order->status !== OrderStatus::Paid) {
            return 'Pesanan ini tidak bisa ditandai refund.';
        }
        if ($order->concert->status === ConcertStatus::Cancelled) {
            return null;
        }
        if ($order->items()->whereHas('ticket', fn ($q) => $q->whereNotNull('redeemed_at'))->exists()) {
            return 'Ada tiket yang sudah ditukar.';
        }

        return $order->concert->starts_at->isPast() ? 'Konser sudah mulai.' : null;
    }

    private function voidTickets(Order $order): void
    {
        $items = $order->items()->with('ticket')->get();
        $items->each(fn ($item) => $item->ticket?->update(['voided_at' => now()]));

        // Konser batal: kursi tidak dijual lagi, jadi tidak perlu dilepas
        if ($order->concert->status === ConcertStatus::Cancelled) {
            return;
        }

        $counts = $items->countBy('ticket_category_id')->sortKeys();
        $categories = TicketCategory::whereKey($counts->keys()->all())->orderBy('id')->lockForUpdate()->get();

        Seat::where('order_id', $order->id)->update(['status' => SeatStatus::Available, 'order_id' => null]);
        foreach ($categories as $category) {
            $category->decrement('sold', $counts[$category->id]);
        }
    }
}
