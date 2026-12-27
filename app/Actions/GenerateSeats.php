<?php

namespace App\Actions;

use App\Enums\SeatStatus;
use App\Models\OrderItem;
use App\Models\TicketCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GenerateSeats
{
    public function handle(TicketCategory $category, int $rows, int $perRow): void
    {
        DB::transaction(function () use ($category, $rows, $perRow) {
            TicketCategory::whereKey($category->id)->lockForUpdate()->first();
            $seats = $category->seats()->orderBy('id')->lockForUpdate()->get();
            $labels = array_slice(range('A', 'Z'), 0, $rows);

            $outside = $seats->filter(fn ($s) => ! in_array($s->row_label, $labels, true) || $s->number > $perRow);
            $used = $outside->contains(fn ($s) => in_array($s->status, [SeatStatus::Held, SeatStatus::Sold], true))
                || OrderItem::whereIn('seat_id', $outside->modelKeys())->exists();

            if ($used) {
                throw ValidationException::withMessages(['rows' => 'Denah tidak bisa diperkecil karena ada kursi yang sudah dipesan.']);
            }
            $category->seats()->whereKey($outside->modelKeys())->delete();

            $existing = $seats->mapWithKeys(fn ($s) => [$s->row_label.'-'.$s->number => true]);
            foreach ($labels as $label) {
                foreach (range(1, $perRow) as $number) {
                    if (! isset($existing[$label.'-'.$number])) {
                        $category->seats()->create(['row_label' => $label, 'number' => $number, 'status' => SeatStatus::Available]);
                    }
                }
            }

            $this->syncQuota($category);
        });
    }

    // Kuota berkursi selalu dihitung dari denah
    public function syncQuota(TicketCategory $category): void
    {
        $category->update(['quota' => $category->seats()->where('status', '!=', SeatStatus::Blocked)->count()]);
    }
}
