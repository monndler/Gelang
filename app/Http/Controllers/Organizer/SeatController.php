<?php

namespace App\Http\Controllers\Organizer;

use App\Actions\GenerateSeats;
use App\Enums\CategoryType;
use App\Enums\ConcertStatus;
use App\Enums\SeatStatus;
use App\Http\Controllers\Controller;
use App\Models\Concert;
use App\Models\TicketCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SeatController extends Controller
{
    public function index(Concert $concert, TicketCategory $category): Response
    {
        Gate::authorize('manage', $concert);
        abort_unless($category->type === CategoryType::Seated, 404);

        return Inertia::render('organizer/SeatEditor', [
            'concert' => $concert->only('id', 'title', 'status'),
            'category' => $category->only('id', 'name', 'quota'),
            'seats' => $category->seats()->orderBy('row_label')->orderBy('number')->get(['id', 'row_label', 'number', 'status']),
        ]);
    }

    public function update(Request $request, Concert $concert, TicketCategory $category, GenerateSeats $generator): RedirectResponse
    {
        Gate::authorize('manage', $concert);
        abort_if($concert->status === ConcertStatus::Cancelled, 403);
        abort_unless($category->type === CategoryType::Seated, 404);

        $data = $request->validate([
            'seat_ids' => 'required|array|max:520',
            'seat_ids.*' => 'integer|distinct',
            'blocked' => 'required|boolean',
        ]);

        DB::transaction(function () use ($category, $data, $generator) {
            TicketCategory::whereKey($category->id)->lockForUpdate()->first();
            // Lewat relasi kategori, jadi id kursi milik kategori lain tidak ikut
            $seats = $category->seats()->whereKey($data['seat_ids'])->orderBy('id')->lockForUpdate()->get();

            if ($seats->count() !== count($data['seat_ids'])
                || $seats->contains(fn ($s) => ! in_array($s->status, [SeatStatus::Available, SeatStatus::Blocked], true))) {
                throw ValidationException::withMessages(['seat_ids' => 'Kursi yang ditahan atau terjual tidak bisa diubah.']);
            }

            $category->seats()->whereKey($seats->modelKeys())
                ->update(['status' => $data['blocked'] ? SeatStatus::Blocked : SeatStatus::Available]);
            $generator->syncQuota($category);
        });

        return back()->with('status', $data['blocked'] ? 'Kursi diblokir.' : 'Blokir kursi dibuka.');
    }
}
