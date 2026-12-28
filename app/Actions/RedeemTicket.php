<?php

namespace App\Actions;

use App\Enums\ConcertStatus;
use App\Enums\OrderStatus;
use App\Models\Concert;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RedeemTicket
{
    /** @return array{result: 'ok'|'used'|'refunded'|'invalid', holder?: string, detail?: string, at?: string} */
    public function handle(Concert $concert, User $staff, string $input): array
    {
        $input = trim($input);
        $compact = Str::upper(str_replace([' ', '-'], '', $input));
        $code = strlen($compact) === 8 ? substr($compact, 0, 4).'-'.substr($compact, 4) : null;

        $found = Ticket::query()
            ->where(fn ($q) => $q->where('qr_token', $input)->when($code, fn ($w) => $w->orWhere('code', $code)))
            // Tiket konser lain dianggap tidak valid
            ->whereHas('item.order', fn ($q) => $q->where('concert_id', $concert->id))
            ->with('item')->first();

        if (! $found) {
            return ['result' => 'invalid'];
        }

        return DB::transaction(function () use ($concert, $staff, $found) {
            // Kunci order dulu, baris yang sama dikunci saat panitia menandai refund
            $order = Order::lockForUpdate()->findOrFail($found->item->order_id);
            $ticket = Ticket::lockForUpdate()->findOrFail($found->id);
            $item = $ticket->item()->with('category', 'seat')->first();

            $info = [
                'holder' => $item->holder_name,
                'detail' => $item->category->name.($item->seat ? ', kursi '.$item->seat->row_label.$item->seat->number : ''),
            ];

            if ($ticket->voided_at || $order->status === OrderStatus::Refunded) {
                return ['result' => 'refunded'] + $info;
            }
            if ($order->status !== OrderStatus::Paid || $concert->fresh()->status === ConcertStatus::Cancelled) {
                return ['result' => 'invalid'] + $info;
            }

            $timezone = $concert->venue->timezone;
            if ($ticket->redeemed_at) {
                return ['result' => 'used', 'at' => $ticket->redeemed_at->timezone($timezone)->format('H.i T')] + $info;
            }

            $ticket->update(['redeemed_at' => now(), 'redeemed_by' => $staff->id]);

            return ['result' => 'ok'] + $info;
        }, 3);
    }
}
