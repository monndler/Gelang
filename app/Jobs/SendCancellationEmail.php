<?php

namespace App\Jobs;

use App\Mail\CancellationMail;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendCancellationEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Order $order) {}

    public function handle(): void
    {
        $this->order->load('user', 'concert.organizer');
        Mail::to($this->order->email ?? $this->order->user->email)->send(new CancellationMail($this->order));
    }
}
