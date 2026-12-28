<?php

namespace App\Jobs;

use App\Mail\TicketMail;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendTicketEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Order $order) {}

    public function handle(): void
    {
        $this->order->load('concert.venue', 'concert.organizer', 'items.category', 'items.seat', 'items.ticket');
        Mail::to($this->order->email)->send(new TicketMail($this->order));
    }
}
