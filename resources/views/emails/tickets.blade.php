Halo,

Pembayaran pesanan {!! $order->code !!} sudah diterima.

{!! $order->concert->title !!}
{!! $order->concert->starts_at->timezone($order->concert->venue->timezone)->locale('id')->translatedFormat('l, j F Y, H.i T') !!}
{!! $order->concert->venue->name !!}, {!! $order->concert->venue->city !!}

Tiket:
@foreach ($order->items as $item)
- {!! $item->holder_name !!}, {!! $item->category->name !!}@if ($item->seat), kursi {!! $item->seat->row_label.$item->seat->number !!}@endif, kode {!! $item->ticket->code !!}
@endforeach

QR tiap tiket ada di halaman Tiket kamu (login dulu):
{!! url('/tickets') !!}

Jangan bagikan kode tiket ke orang lain.
Panitia: {!! $order->concert->organizer->name !!}, {!! $order->concert->organizer->contact_phone !!}
