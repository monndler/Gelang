<?php

namespace App\Http\Controllers;

use App\Actions\ApplyMidtransStatus;
use App\Actions\CreateOrder;
use App\Actions\ExpireOrder;
use App\Enums\ConcertStatus;
use App\Enums\OrderStatus;
use App\Enums\OrganizerStatus;
use App\Enums\SeatStatus;
use App\Models\Concert;
use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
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
        $order->load('concert.organizer', 'items.category', 'items.seat');

        return Inertia::render('checkout/Hold', [
            'order' => [
                'code' => $order->code,
                'total' => (int) $order->total,
                'status' => $order->status,
                'expiresAt' => $order->expires_at->toIso8601String(),
                'email' => $order->email ?? $order->user->email,
                'qrUrl' => $order->qr_url,
                'items' => $order->items->map(fn ($i) => [
                    'id' => $i->id,
                    'category' => $i->category->name,
                    'seat' => $i->seat ? $i->seat->row_label.$i->seat->number : null,
                    'price' => (int) $i->unit_price,
                    'holder' => $i->holder_name ?? '',
                ]),
            ],
            'concert' => $order->concert->only('slug', 'title'),
            'organizer' => $order->concert->organizer->only('name', 'contact_phone', 'contact_email'),
        ]);
    }

    public function destroy(Order $order, ExpireOrder $expire): RedirectResponse
    {
        Gate::authorize('view', $order);
        $expire->handle($order);

        return redirect()->route('concerts.show', $order->concert->slug);
    }

    public function pay(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('view', $order);
        $data = $request->validate([
            'email' => 'required|email|max:255',
            'holders' => 'required|array',
            'holders.*' => 'required|string|max:100',
        ]);

        // Kunci supaya klik dobel tidak membuat dua transaksi
        Cache::lock("charge-{$order->id}", 30)->block(5, function () use ($order, $data) {
            $order->refresh();
            if ($order->status !== OrderStatus::Pending || $order->expires_at->isPast()) {
                $this->payError('Waktu tahan sudah habis.');
            }
            if ($order->qr_url) {
                return;
            }

            DB::transaction(function () use ($order, $data) {
                foreach ($order->items()->get() as $item) {
                    $name = trim($data['holders'][$item->id] ?? '');
                    if ($name === '') {
                        $this->payError('Nama setiap pemegang tiket wajib diisi.');
                    }
                    $item->update(['holder_name' => $name]);
                }
                $order->update(['email' => $data['email']]);
            });

            // Midtrans dipanggil di luar transaksi database
            try {
                $url = MidtransService::for($order->concert->organizer)->chargeQris($order);
            } catch (Throwable $e) {
                report($e);
                $this->payError('QRIS belum bisa dibuat. Coba lagi, atau ubah pilihan tiket. Kalau tetap gagal, hubungi panitia.');
            }
            $order->update(['qr_url' => $url]);
        });

        return back();
    }

    public function check(Order $order, ApplyMidtransStatus $apply): RedirectResponse
    {
        Gate::authorize('view', $order);
        abort_unless($order->qr_url, 404);

        try {
            $payload = MidtransService::for($order->concert->organizer)->status($order->code);
        } catch (Throwable $e) {
            report($e);
            $this->payError('Status belum bisa dicek. Coba lagi sebentar.');
        }
        $apply->handle($order, $payload);

        return back();
    }

    public function qr(Order $order): StreamedResponse
    {
        Gate::authorize('view', $order);
        abort_unless($order->qr_url, 404);
        $image = Http::timeout(15)->get($order->qr_url)->throw()->body();

        return response()->streamDownload(fn () => print($image), "qris-{$order->code}.png", ['Content-Type' => 'image/png']);
    }

    private function payError(string $message): never
    {
        throw ValidationException::withMessages(['payment' => $message]);
    }

    private function concert(string $slug): Concert
    {
        return Concert::where('slug', $slug)->where('status', ConcertStatus::Published)
            ->whereHas('organizer', fn ($q) => $q->where('status', OrganizerStatus::Active))
            ->firstOrFail();
    }
}
