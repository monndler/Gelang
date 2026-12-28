Halo,

Konser {!! $order->concert->title !!} dibatalkan oleh panitia.
Pesanan kamu: {!! $order->code !!}

Refund dilakukan langsung oleh panitia. Hubungi:
{!! $order->concert->organizer->name !!}
WhatsApp: {!! $order->concert->organizer->contact_phone !!}
Email: {!! $order->concert->organizer->contact_email !!}
