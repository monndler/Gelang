<?php

namespace App\Http\Controllers\Organizer;

use App\Actions\MarkRefunded;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $organizer = $request->user()->managedOrganizer();
        abort_unless($organizer, 404);
        Gate::authorize('update', $organizer);

        $f = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'concert' => 'nullable|integer',
        ]);

        // Dibatasi ke konser milik penyelenggara ini, filter apa pun tidak bisa keluar dari batas itu
        $query = Order::whereHas('concert', fn ($q) => $q->where('organizer_id', $organizer->id));

        if ($q = $f['q'] ?? null) {
            $query->where(fn ($w) => $w->where('code', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"))
                ->orWhereHas('items', fn ($i) => $i->where('holder_name', 'like', "%{$q}%")));
        }
        if ($status = $f['status'] ?? null) {
            $query->where('status', $status);
        }
        if ($concert = $f['concert'] ?? null) {
            $query->where('concert_id', $concert);
        }

        return Inertia::render('organizer/Orders', [
            'filters' => (object) $f,
            'concerts' => $organizer->concerts()->latest('id')->get(['id', 'title']),
            'orders' => $query->with('concert:id,title', 'user:id,name')->latest('id')->paginate(20)->withQueryString()
                ->through(fn (Order $o) => [
                    'code' => $o->code,
                    'buyer' => $o->user->name,
                    'concert' => $o->concert->title,
                    'total' => (int) $o->total,
                    'status' => $o->status,
                ]),
        ]);
    }

    public function show(Order $order, MarkRefunded $refund): Response
    {
        Gate::authorize('manage', $order);
        $order->load('user', 'concert', 'items.category', 'items.seat', 'items.ticket', 'refund');

        return Inertia::render('organizer/OrderShow', [
            'order' => [
                'code' => $order->code,
                'status' => $order->status,
                'total' => (int) $order->total,
                'buyer' => $order->user->name,
                'email' => $order->email ?? $order->user->email,
                'concert' => $order->concert->title,
                'refundProblem' => $refund->problem($order),
                'note' => $order->refund?->note,
                'tickets' => $order->items->map(fn ($i) => [
                    'id' => $i->id,
                    'holder' => $i->holder_name,
                    'category' => $i->category->name,
                    'seat' => $i->seat ? $i->seat->row_label.$i->seat->number : null,
                    'code' => $i->ticket?->code,
                    'state' => ! $i->ticket ? 'Belum terbit'
                        : ($i->ticket->voided_at ? 'Hangus' : ($i->ticket->redeemed_at ? 'Sudah ditukar' : 'Belum ditukar')),
                ]),
            ],
        ]);
    }

    public function refund(Request $request, Order $order, MarkRefunded $refund): RedirectResponse
    {
        Gate::authorize('manage', $order);
        $data = $request->validate(['note' => 'nullable|string|max:500']);
        $refund->handle($order, $request->user(), $data['note'] ?? null);

        return back()->with('status', 'Pesanan ditandai sudah refund.');
    }
}
