<?php

namespace App\Actions;

use App\Enums\CategoryType;
use App\Enums\ConcertStatus;
use App\Enums\OrderStatus;
use App\Enums\OrganizerStatus;
use App\Enums\SeatStatus;
use App\Models\Concert;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Seat;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateOrder
{
    public const MAX_TICKETS = 4;
    public const HOLD_MINUTES = 15;

    public function __construct(private ExpireOrder $expire) {}

    /**
     * @param  int[]  $seatIds
     * @param  array<int,int>  $quantities  [id kategori berdiri => jumlah]
     */
    public function handle(User $user, Concert $concert, array $seatIds, array $quantities): Order
    {
        $quantities = array_filter(array_map('intval', $quantities));
        $total = count($seatIds) + array_sum($quantities);

        if ($total < 1) {
            $this->fail('Pilih minimal satu tiket.');
        }
        if ($concert->status !== ConcertStatus::Published
            || $concert->organizer->status !== OrganizerStatus::Active
            || $concert->sales_start_at->isFuture()
            || $concert->sales_end_at->isPast()) {
            $this->fail('Penjualan tiket konser ini sedang tidak dibuka.');
        }

        return DB::transaction(function () use ($user, $concert, $seatIds, $quantities, $total) {
            // Kunci user: dua tab tidak bisa melewati batas tiket
            User::whereKey($user->id)->lockForUpdate()->first();

            // Tahanan lama diganti. Kalau yang baru gagal, ikut di-rollback.
            Order::where('user_id', $user->id)->where('concert_id', $concert->id)
                ->where('status', OrderStatus::Pending)->get()
                ->each(fn (Order $old) => $this->expire->handle($old));

            $owned = OrderItem::whereHas('order', fn ($q) => $q->where('user_id', $user->id)
                ->where('concert_id', $concert->id)->where('status', OrderStatus::Paid))->count();
            if ($owned + $total > self::MAX_TICKETS) {
                $this->fail('Maksimal '.self::MAX_TICKETS.' tiket per akun untuk satu konser.');
            }

            // Urutan kunci: kategori lalu kursi, masing-masing urut id
            $categoryIds = Seat::whereKey($seatIds)->pluck('ticket_category_id')
                ->merge(array_keys($quantities))->unique()->values();
            $categories = $concert->categories()->whereKey($categoryIds->all())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $seats = Seat::whereKey($seatIds)->orderBy('id')->lockForUpdate()->get();

            if ($seats->count() !== count($seatIds) || $seats->contains(fn (Seat $s) => $s->status !== SeatStatus::Available
                || $categories->get($s->ticket_category_id)?->type !== CategoryType::Seated)) {
                $this->fail('Ada kursi yang sudah tidak tersedia. Pilih kursi lain.');
            }

            foreach ($quantities as $id => $qty) {
                $category = $categories->get($id);
                if ($qty < 1 || $category?->type !== CategoryType::Standing
                    || $category->quota - $category->reserved - $category->sold < $qty) {
                    $this->fail('Sisa tiket tidak cukup.');
                }
            }

            // Harga selalu diambil dari database
            $items = $seats->map(fn (Seat $s) => ['ticket_category_id' => $s->ticket_category_id, 'seat_id' => $s->id]);
            foreach ($quantities as $id => $qty) {
                for ($i = 0; $i < $qty; $i++) {
                    $items->push(['ticket_category_id' => $id, 'seat_id' => null]);
                }
            }
            $items = $items->map(fn (array $item) => $item + ['unit_price' => $categories[$item['ticket_category_id']]->price]);

            $order = Order::create([
                'user_id' => $user->id,
                'concert_id' => $concert->id,
                'code' => 'GL-'.Str::upper(Str::random(10)),
                'total' => $items->sum('unit_price'),
                'status' => OrderStatus::Pending,
                'expires_at' => now()->addMinutes(self::HOLD_MINUTES),
            ]);
            $order->items()->createMany($items->all());

            Seat::whereKey($seats->modelKeys())->update(['status' => SeatStatus::Held, 'order_id' => $order->id]);
            foreach ($items->countBy('ticket_category_id') as $id => $count) {
                $categories[$id]->increment('reserved', $count);
            }

            return $order;
        }, 3);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['tickets' => $message]);
    }
}
