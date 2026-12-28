<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CancellationMail extends Mailable
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Konser dibatalkan: '.$this->order->concert->title);
    }

    public function content(): Content
    {
        return new Content(text: 'emails.cancelled');
    }
}
