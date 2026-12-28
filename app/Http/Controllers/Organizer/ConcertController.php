<?php

namespace App\Http\Controllers\Organizer;

use App\Enums\ConcertStatus;
use App\Enums\OrderStatus;
use App\Enums\OrganizerStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendCancellationEmail;
use App\Models\Concert;
use App\Models\Organizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ConcertController extends Controller
{
    private const TIMES = ['doors_open_at', 'starts_at', 'sales_start_at', 'sales_end_at'];

    public function index(Request $request): Response
    {
        return Inertia::render('organizer/Concerts', [
            // Selalu lewat relasi organizer supaya data penyelenggara lain tidak ikut
            'concerts' => $this->organizer($request)->concerts()->latest('id')
                ->paginate(20, ['id', 'title', 'status']),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->organizer($request);

        return Inertia::render('organizer/ConcertForm', ['concert' => null, 'categories' => []]);
    }

    public function store(Request $request): RedirectResponse
    {
        $organizer = $this->organizer($request);
        $concert = $this->save($request, $organizer, new Concert(['status' => ConcertStatus::Draft]));

        return redirect()->route('organizer.concerts.edit', $concert)->with('status', 'Draf disimpan. Tambahkan kategori tiket.');
    }

    public function edit(Concert $concert): Response
    {
        Gate::authorize('manage', $concert);
        $venue = $concert->venue;

        $data = $concert->only('id', 'title', 'artist', 'description', 'terms', 'status');
        foreach (self::TIMES as $field) {
            $data[$field] = $concert->{$field}->copy()->setTimezone($venue->timezone)->format('Y-m-d\TH:i');
        }

        return Inertia::render('organizer/ConcertForm', [
            'concert' => $data + [
                'lineup' => implode("\n", $concert->lineup ?? []),
                'poster' => $concert->poster_path ? Storage::url($concert->poster_path) : null,
                'venue_name' => $venue->name,
                'venue_address' => $venue->address,
                'city' => $venue->city,
                'timezone' => $venue->timezone,
                'latitude' => $venue->latitude,
                'longitude' => $venue->longitude,
            ],
            'categories' => $concert->categories()->withMax('seats', 'row_label')->withMax('seats', 'number')
                ->orderByDesc('price')->get()->map(fn ($c) => [
                    'id' => $c->id, 'name' => $c->name, 'type' => $c->type, 'price' => (int) $c->price, 'quota' => $c->quota,
                    'rows' => $c->seats_max_row_label ? ord($c->seats_max_row_label) - 64 : null,
                    'per_row' => $c->seats_max_number,
                ]),
        ]);
    }

    public function update(Request $request, Concert $concert): RedirectResponse
    {
        Gate::authorize('manage', $concert);
        abort_if($concert->status === ConcertStatus::Cancelled, 403);
        $this->save($request, $concert->organizer, $concert);

        return back()->with('status', 'Konser disimpan.');
    }

    public function publish(Concert $concert): RedirectResponse
    {
        Gate::authorize('manage', $concert);
        abort_unless($concert->status === ConcertStatus::Draft, 403);

        $problem = match (true) {
            $concert->organizer->status !== OrganizerStatus::Active => 'Penyelenggara belum disetujui admin.',
            ! $concert->categories()->where('quota', '>', 0)->exists() => 'Tambahkan minimal satu kategori tiket.',
            $concert->starts_at->isPast() => 'Jadwal konser sudah lewat.',
            default => null,
        };
        if ($problem) {
            throw ValidationException::withMessages(['publish' => $problem]);
        }

        $concert->update(['status' => ConcertStatus::Published]);

        return back()->with('status', 'Konser terbit.');
    }

    public function cancel(Concert $concert): RedirectResponse
    {
        Gate::authorize('manage', $concert);
        abort_unless($concert->status === ConcertStatus::Published, 403);
        $concert->update(['status' => ConcertStatus::Cancelled]);

        // Email dikirim lewat queue, satu per pesanan yang sudah dibayar
        $concert->orders()->whereIn('status', [OrderStatus::Paid, OrderStatus::NeedsRefund])
            ->eachById(fn ($order) => SendCancellationEmail::dispatch($order));

        return back()->with('status', 'Konser dibatalkan.');
    }

    public function destroy(Concert $concert): RedirectResponse
    {
        Gate::authorize('manage', $concert);
        abort_unless($concert->status === ConcertStatus::Draft && ! $concert->orders()->exists(), 403);

        $poster = $concert->poster_path;
        $concert->delete();
        if ($poster) {
            Storage::disk('public')->delete($poster);
        }

        return redirect()->route('organizer.concerts.index')->with('status', 'Draf dihapus.');
    }

    private function organizer(Request $request): Organizer
    {
        $organizer = $request->user()->managedOrganizer();
        abort_unless($organizer, 404);
        Gate::authorize('update', $organizer);

        return $organizer;
    }

    private function save(Request $request, Organizer $organizer, Concert $concert): Concert
    {
        $time = 'required|date_format:Y-m-d\TH:i';
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'artist' => 'required|string|max:150',
            'description' => 'nullable|string|max:5000',
            'terms' => 'nullable|string|max:5000',
            'lineup' => 'nullable|string|max:2000',
            'venue_name' => 'required|string|max:150',
            'venue_address' => 'required|string|max:500',
            'city' => 'required|string|max:100',
            'timezone' => 'required|in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'starts_at' => $time,
            'doors_open_at' => "$time|before_or_equal:starts_at",
            'sales_start_at' => "$time|before:sales_end_at",
            'sales_end_at' => "$time|before_or_equal:starts_at",
            'poster' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        // Input memakai jam venue, database menyimpan UTC
        foreach (self::TIMES as $field) {
            $concert->{$field} = Carbon::createFromFormat('Y-m-d\TH:i', $data[$field], $data['timezone'])->startOfMinute()->utc();
        }

        $oldPoster = $concert->poster_path;
        if ($request->hasFile('poster')) {
            $concert->poster_path = $request->file('poster')->store('posters', 'public');
        }

        DB::transaction(function () use ($organizer, $concert, $data) {
            $venue = $organizer->venues()->updateOrCreate(
                ['name' => $data['venue_name'], 'address' => $data['venue_address'], 'city' => $data['city']],
                ['timezone' => $data['timezone'], 'latitude' => $data['latitude'] ?? null, 'longitude' => $data['longitude'] ?? null],
            );

            $concert->fill([
                'organizer_id' => $organizer->id,
                'venue_id' => $venue->id,
                'title' => $data['title'],
                'artist' => $data['artist'],
                'description' => $data['description'] ?? null,
                'terms' => $data['terms'] ?? null,
                'lineup' => collect(preg_split('/\R/', $data['lineup'] ?? ''))->map(fn ($l) => trim($l))->filter()->unique()->values()->all(),
            ]);

            if (! $concert->exists) {
                $base = Str::slug($data['title']) ?: 'konser';
                $concert->slug = Concert::where('slug', $base)->exists() ? $base.'-'.Str::lower(Str::random(5)) : $base;
            }

            $concert->save();
        });

        if ($oldPoster && $oldPoster !== $concert->poster_path) {
            Storage::disk('public')->delete($oldPoster);
        }

        return $concert;
    }
}
