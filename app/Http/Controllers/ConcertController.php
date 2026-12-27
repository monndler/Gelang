<?php

namespace App\Http\Controllers;

use App\Enums\ConcertStatus;
use App\Enums\OrganizerStatus;
use App\Models\Concert;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ConcertController extends Controller
{
    public function index(Request $request): Response
    {
        $f = $request->validate([
            'q' => 'nullable|string|max:100',
            'cities' => 'nullable|array',
            'cities.*' => 'string',
            'month' => 'nullable|date_format:Y-m',
            'price' => 'nullable|in:low,mid,high',
            'sort' => 'nullable|in:date,cheap,expensive',
        ]);

        $base = fn () => Concert::query()
            ->where('status', ConcertStatus::Published)
            ->where('starts_at', '>=', now())
            ->whereHas('organizer', fn ($o) => $o->where('status', OrganizerStatus::Active));

        $card = fn () => $base()->with('venue')
            ->withMin('categories', 'price')
            ->withSum('categories', 'quota')
            ->withSum('categories', 'reserved')
            ->withSum('categories', 'sold');

        $query = $card();

        if ($q = $f['q'] ?? null) {
            $query->where(fn ($w) => $w->where('title', 'like', "%{$q}%")
                ->orWhere('artist', 'like', "%{$q}%")
                ->orWhereHas('venue', fn ($v) => $v->where('name', 'like', "%{$q}%")->orWhere('city', 'like', "%{$q}%")));
        }
        if ($cities = $f['cities'] ?? null) {
            $query->whereHas('venue', fn ($v) => $v->whereIn('city', $cities));
        }
        if ($month = $f['month'] ?? null) {
            [$y, $m] = explode('-', $month);
            $query->whereYear('starts_at', $y)->whereMonth('starts_at', $m);
        }
        if ($price = $f['price'] ?? null) {
            $min = '(select min(price) from ticket_categories where concert_id = concerts.id)';
            match ($price) {
                'low' => $query->whereRaw("$min < 250000"),
                'mid' => $query->whereRaw("$min between 250000 and 500000"),
                'high' => $query->whereRaw("$min > 500000"),
            };
        }
        match ($f['sort'] ?? 'date') {
            'cheap' => $query->orderBy('categories_min_price'),
            'expensive' => $query->orderByDesc('categories_min_price'),
            default => $query->orderBy('starts_at'),
        };

        $hero = $card()->orderBy('starts_at')->first();

        return Inertia::render('Home', [
            'filters' => (object) $f,
            'hero' => $hero ? $this->toCard($hero) : null,
            'concerts' => $query->paginate(6)->withQueryString()->through(fn ($c) => $this->toCard($c)),
            'cities' => Venue::whereIn('id', $base()->select('venue_id'))->distinct()->orderBy('city')->pluck('city'),
            'months' => $base()->orderBy('starts_at')->pluck('starts_at')->map->format('Y-m')->unique()->values(),
        ]);
    }

    private function toCard(Concert $c): array
    {
        $left = $c->categories_sum_quota - $c->categories_sum_reserved - $c->categories_sum_sold;

        return [
            'slug' => $c->slug,
            'title' => $c->title,
            'venue' => $c->venue->name,
            'city' => $c->venue->city,
            'date' => $c->starts_at->timezone($c->venue->timezone)->locale('id')->translatedFormat('l, j F Y'),
            'price' => (int) $c->categories_min_price,
            'poster' => $c->poster_path ? Storage::url($c->poster_path) : null,
            'status' => $left <= 0 ? 'soldout' : ($left <= $c->categories_sum_quota * 0.15 ? 'low' : 'available'),
        ];
    }
}
