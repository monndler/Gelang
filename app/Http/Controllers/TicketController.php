<?php

namespace App\Http\Controllers;

use App\Enums\ConcertStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $tab = in_array($request->query('tab'), ['done', 'refund'], true) ? $request->query('tab') : 'upcoming';
        $over = now()->subHours(6); // konser dianggap selesai 6 jam setelah mulai

        // Hanya pesanan milik akun yang sedang login
        $query = Order::where('user_id', $request->user()->id);

        if ($tab === 'refund') {
            $query->where(fn ($q) => $q->whereIn('status', [OrderStatus::Refunded, OrderStatus::NeedsRefund])
                ->orWhere(fn ($w) => $w->where('status', OrderStatus::Paid)
                    ->whereHas('concert', fn ($c) => $c->where('status', ConcertStatus::Cancelled))));
        } else {
            $query->where('status', OrderStatus::Paid)->whereHas('concert', fn ($c) => $c
                ->where('status', '!=', ConcertStatus::Cancelled)
                ->where('starts_at', $tab === 'done' ? '<' : '>=', $over));
        }

        $orders = $query->with('concert.venue', 'concert.organizer', 'items.category', 'items.seat', 'items.ticket')
            ->latest('id')->paginate(10)->withQueryString()
            ->through(fn (Order $o) => [
                'code' => $o->code,
                'title' => $o->concert->title,
                'date' => $o->concert->starts_at->timezone($o->concert->venue->timezone)->locale('id')->translatedFormat('l, j F Y, H.i T'),
                'venue' => $o->concert->venue->name,
                'organizer' => $o->concert->organizer->only('name', 'contact_phone', 'contact_email'),
                'tickets' => $o->items->map(fn ($i) => [
                    'id' => $i->id,
                    'holder' => $i->holder_name,
                    'category' => $i->category->name,
                    'seat' => $i->seat ? $i->seat->row_label.$i->seat->number : null,
                    'code' => $i->ticket?->code,
                    // QR hanya dikirim untuk tiket yang masih bisa dipakai
                    'qr' => $tab === 'upcoming' && ! $i->ticket?->voided_at && ! $i->ticket?->redeemed_at ? $i->ticket?->qr_token : null,
                    'state' => $i->ticket?->voided_at ? 'Hangus' : ($i->ticket?->redeemed_at ? 'Sudah dipakai' : null),
                ]),
            ]);

        return Inertia::render('tickets/Index', ['tab' => $tab, 'orders' => $orders]);
    }
}
