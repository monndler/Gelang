<?php

namespace App\Http\Controllers\Organizer;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Organizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SummaryController extends Controller
{
    private const TIMEZONE = 'Asia/Jakarta';

    public function index(Request $request): Response
    {
        $organizer = $this->organizer($request);
        $concertId = $request->integer('concert') ?: null;
        $orders = fn () => $this->orders($organizer, $concertId);
        $paidItems = fn () => OrderItem::whereIn('order_id', $orders()->where('status', OrderStatus::Paid)->select('id'));

        // Penjualan 14 hari terakhir, tanggal mengikuti WIB
        $start = now(self::TIMEZONE)->subDays(13)->startOfDay();
        $daily = $orders()->where('status', OrderStatus::Paid)->where('paid_at', '>=', $start->copy()->utc())
            ->withCount('items')->get(['id', 'paid_at'])
            ->groupBy(fn (Order $o) => $o->paid_at->timezone(self::TIMEZONE)->format('Y-m-d'))
            ->map->sum('items_count');

        return Inertia::render('organizer/Summary', [
            'concertId' => $concertId,
            'concerts' => $organizer->concerts()->latest('id')->get(['id', 'title']),
            'stats' => [
                'sold' => $paidItems()->count(),
                'revenue' => (int) $orders()->where('status', OrderStatus::Paid)->sum('total'),
                'waiting' => $orders()->where('status', OrderStatus::Pending)->where('expires_at', '>', now())->count(),
                'checkedIn' => $paidItems()->whereHas('ticket', fn ($q) => $q->whereNotNull('redeemed_at'))->count(),
            ],
            'chart' => collect(range(0, 13))->map(function (int $i) use ($start, $daily) {
                $day = $start->copy()->addDays($i);

                return ['label' => $day->format('d/m'), 'tickets' => (int) ($daily[$day->format('Y-m-d')] ?? 0)];
            }),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $organizer = $this->organizer($request);
        $query = $this->orders($organizer, $request->integer('concert') ?: null)
            ->whereIn('status', [OrderStatus::Paid, OrderStatus::NeedsRefund, OrderStatus::Refunded])
            ->with('user', 'concert', 'items.category', 'items.seat', 'items.ticket');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // supaya Excel membaca UTF-8
            $row = fn (array $cells) => fputcsv($out, array_map($this->safe(...), $cells), ',', '"', '');
            $row(['Pesanan', 'Status', 'Konser', 'Pembeli', 'Email', 'Pemegang tiket', 'Kategori', 'Kursi', 'Harga', 'Ditukar', 'Dibayar (WIB)']);

            $query->chunkById(200, function ($orders) use ($row) {
                foreach ($orders as $order) {
                    foreach ($order->items as $item) {
                        // Kode tiket sengaja tidak diekspor karena bisa dipakai masuk
                        $row([
                            $order->code, $order->status->value, $order->concert->title,
                            $order->user->name, $order->email ?? $order->user->email,
                            $item->holder_name, $item->category->name,
                            $item->seat ? $item->seat->row_label.$item->seat->number : '',
                            $item->unit_price,
                            $item->ticket?->redeemed_at ? 'ya' : 'tidak',
                            $order->paid_at?->timezone(self::TIMEZONE)->format('Y-m-d H:i'),
                        ]);
                    }
                }
            });
            fclose($out);
        }, 'penjualan-'.now(self::TIMEZONE)->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // Isian pembeli yang diawali tanda rumus jangan sampai dijalankan Excel
    private function safe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    private function orders(Organizer $organizer, ?int $concertId): Builder
    {
        return Order::query()
            ->whereHas('concert', fn ($q) => $q->where('organizer_id', $organizer->id))
            ->when($concertId, fn ($q) => $q->where('concert_id', $concertId));
    }

    private function organizer(Request $request): Organizer
    {
        $organizer = $request->user()->managedOrganizer();
        abort_unless($organizer, 404);
        Gate::authorize('update', $organizer);

        return $organizer;
    }
}
