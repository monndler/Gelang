<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

// Dipakai webhook dan tombol "Cek status"
class ApplyMidtransStatus
{
    public function __construct(private MarkOrderPaid $paid, private ExpireOrder $expire) {}

    public function handle(Order $order, array $payload): void
    {
        $status = $payload['transaction_status'] ?? null;

        if (in_array($status, ['settlement', 'capture'], true)) {
            abort_unless((int) round((float) ($payload['gross_amount'] ?? 0)) === (int) $order->total, 422, 'Nominal tidak cocok.');
            $this->paid->handle($order);
        } elseif ($status === 'expire') {
            $this->expire->handle($order);
        } elseif (in_array($status, ['deny', 'cancel', 'failure'], true)) {
            DB::transaction(function () use ($order) {
                $locked = Order::lockForUpdate()->findOrFail($order->id);
                if ($locked->status === OrderStatus::Pending) {
                    $this->expire->handle($locked);
                    $locked->refresh()->update(['status' => OrderStatus::Failed]);
                }
            });
        }
    }
}
