<?php

namespace App\Http\Controllers\Gate;

use App\Actions\RedeemTicket;
use App\Enums\ConcertStatus;
use App\Enums\OrganizerRole;
use App\Http\Controllers\Controller;
use App\Models\Concert;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RedeemController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('gate/Index', [
            'concerts' => $this->allowed($request->user())->where('status', ConcertStatus::Published)
                ->orderBy('starts_at')->get(['id', 'title']),
        ]);
    }

    public function show(Request $request, Concert $concert): Response
    {
        $this->authorizeGate($request->user(), $concert);

        return Inertia::render('gate/Scan', [
            'concert' => $concert->only('id', 'title'),
            'result' => $request->session()->get('scan'),
        ]);
    }

    public function store(Request $request, Concert $concert, RedeemTicket $redeem): RedirectResponse
    {
        $this->authorizeGate($request->user(), $concert);
        $data = $request->validate(['code' => 'required|string|max:64']);
        $key = 'redeem-fail:'.$request->user()->id;

        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages([
                'code' => 'Terlalu banyak kode salah. Tunggu '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        $result = $redeem->handle($concert, $request->user(), $data['code']);
        if ($result['result'] === 'invalid') {
            RateLimiter::hit($key, 60);
        }

        return back()->with('scan', $result + ['id' => uniqid()]);
    }

    // Admin penyelenggara, atau petugas yang masih anggota dan ditugaskan ke konser itu
    private function allowed(User $user): Builder
    {
        $admin = $user->organizers()->wherePivot('role', OrganizerRole::Admin->value)->pluck('organizers.id');
        $member = $user->organizers()->pluck('organizers.id');

        return Concert::query()->where(fn ($q) => $q->whereIn('organizer_id', $admin)
            ->orWhere(fn ($w) => $w->whereIn('organizer_id', $member)
                ->whereHas('gateStaff', fn ($s) => $s->whereKey($user->id))));
    }

    private function authorizeGate(User $user, Concert $concert): void
    {
        abort_unless($this->allowed($user)->whereKey($concert->id)->exists(), 403);
    }
}
