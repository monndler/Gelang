<?php

namespace App\Http\Controllers;

use App\Actions\CreateOrder;
use App\Actions\ExpireOrder;
use App\Enums\ConcertStatus;
use App\Enums\OrderStatus;
use App\Enums\OrganizerStatus;
use App\Enums\SeatStatus;
use App\Models\Concert;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function select(Request $request, string $slug): Response
    {
        $concert = $this->concert($slug);
        $pending = Order::where('user_id', $request->user()->id)->where('concert_id', $concert->id)
            ->where('status', OrderStatus::Pending)->with('items')->first();
        $mine = $pending?->items->countBy('ticket_category_id') ?? collect();

        return Inertia::render('checkout/Select', [
            'concert' => $concert->only('slug', 'title'),
            'max' => CreateOrder::MAX_TICKETS,
            'initialSeats' => $pending?->items->pluck('seat_id')->filter()->values() ?? [],
            'categories' => fn () => $concert->categories()->orderByDesc('price')
                ->with(['seats' => fn ($q) => $q->orderBy('row_label')->orderBy('number')])->get()
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'type' => $c->type,
                    'price' => (int) $c->price,
                    // Tiket yang sedang ditahan pembeli ini masih bisa dipilih lagi
                    'remaining' => max(0, $c->quota - $c->reserved - $c->sold + ($mine[$c->id] ?? 0)),
                    'seats' => $c->seats->map(fn ($s) => [
                        'id' => $s->id,
                        'row_label' => $s->row_label,
                        'number' => $s->number,
                        'status' => $pending && $s->order_id === $pending->id ? SeatStatus::Available : $s->status,
                    ]),
                ]),
        ]);
    }

    public function store(Request $request, string $slug, CreateOrder $createOrder): RedirectResponse
    {
        $data = $request->validate([
            'seat_ids' => 'array|max:4',
            'seat_ids.*' => 'integer|distinct',
            'quantities' => 'array',
            'quantities.*' => 'integer|min:0|max:4',
        ]);

        $order = $createOrder->handle($request->user(), $this->concert($slug), $data['seat_ids'] ?? [], $data['quantities'] ?? []);

        return redirect()->route('orders.show', $order->code);
    }

    public function show(Order $order): Response
    {
        Gate::authorize('view', $order);
        $order->load('concert', 'items.category', 'items.seat');

        return Inertia::render('checkout/Hold', [
            'order' => [
                'code' => $order->code,
                'total' => (int) $order->total,
                'status' => $order->status,
                'expiresAt' => $order->expires_at->toIso8601String(),
                'items' => $order->items->map(fn ($i) => [
                    'id' => $i->id,
                    'category' => $i->category->name,
                    'seat' => $i->seat ? $i->seat->row_label.$i->seat->number : null,
                    'price' => (int) $i->unit_price,
                ]),
            ],
            'concert' => $order->concert->only('slug', 'title'),
        ]);
    }

    public function destroy(Order $order, ExpireOrder $expire): RedirectResponse
    {
        Gate::authorize('view', $order);
        $expire->handle($order);

        return redirect()->route('concerts.show', $order->concert->slug);
    }

    private function concert(string $slug): Concert
    {
        return Concert::where('slug', $slug)->where('status', ConcertStatus::Published)
            ->whereHas('organizer', fn ($q) => $q->where('status', OrganizerStatus::Active))
            ->firstOrFail();
    }
}
