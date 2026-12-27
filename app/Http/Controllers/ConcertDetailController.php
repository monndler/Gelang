<?php

namespace App\Http\Controllers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ConcertDetailController extends Controller
{
    public function __invoke(string $slug): Response
    {
        // Whitelist status: draf tidak boleh terlihat publik
        $concert = DB::table('concerts')
            ->where('slug', $slug)
            ->whereIn('status', ['published', 'cancelled'])
            ->first();
        abort_unless($concert, 404);

        // Kolom dipilih satu per satu supaya server key tidak ikut terkirim
        $organizer = DB::table('organizers')
            ->where('id', $concert->organizer_id)
            ->where('status', 'active')
            ->first(['name', 'contact_phone', 'contact_email']);
        abort_unless($organizer, 404);

        $venue = DB::table('venues')->find($concert->venue_id);

        $categories = DB::table('ticket_categories')
            ->where('concert_id', $concert->id)
            ->orderByDesc('price')
            ->get();

        $availableSeats = DB::table('seats')
            ->whereIn('ticket_category_id', $categories->pluck('id'))
            ->where('status', 'available')
            ->groupBy('ticket_category_id')
            ->selectRaw('ticket_category_id, COUNT(*) as total')
            ->pluck('total', 'ticket_category_id');

        // Waktu disimpan UTC, ditampilkan sesuai zona venue
        $local = fn (?string $value) => $value
            ? Carbon::parse($value, 'UTC')->setTimezone($venue->timezone)->locale('id')
            : null;

        $salesStart = $concert->sales_start_at ? Carbon::parse($concert->sales_start_at, 'UTC') : null;
        $salesEnd = $concert->sales_end_at ? Carbon::parse($concert->sales_end_at, 'UTC') : null;

        $sales = match (true) {
            $concert->status === 'cancelled' => 'cancelled',
            $salesStart?->isFuture() => 'soon',
            (bool) $salesEnd?->isPast() => 'closed',
            default => 'open',
        };

        return Inertia::render('ConcertShow', [
            'concert' => [
                'slug' => $concert->slug,
                'title' => $concert->title,
                'artist' => $concert->artist,
                'description' => $concert->description,
                'terms' => $concert->terms,
                'lineup' => json_decode($concert->lineup ?? '[]', true) ?: [],
                'poster' => $concert->poster_path ? asset('storage/'.$concert->poster_path) : null,
                'date' => $local($concert->starts_at)?->translatedFormat('l, j F Y'),
                'startsAt' => $local($concert->starts_at)?->format('H.i T'),
                'doorsAt' => $local($concert->doors_open_at)?->format('H.i T'),
                'sales' => $sales,
                'salesStart' => $local($concert->sales_start_at)?->translatedFormat('j F Y, H.i T'),
            ],
            'venue' => [
                'name' => $venue->name,
                'address' => $venue->address,
                'city' => $venue->city,
                'latitude' => $venue->latitude,
                'longitude' => $venue->longitude,
            ],
            'organizer' => $organizer,
            'categories' => $categories->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'type' => $c->type,
                'price' => (int) $c->price,
                'remaining' => $c->type === 'seated'
                    ? (int) ($availableSeats[$c->id] ?? 0)
                    : max(0, $c->quota - $c->reserved - $c->sold),
            ]),
        ]);
    }
}
