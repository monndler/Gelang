<?php

namespace App\Http\Controllers\Organizer;

use App\Enums\OrganizerRole;
use App\Http\Controllers\Controller;
use App\Models\Organizer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    public function index(Request $request): Response
    {
        $organizer = $this->organizer($request);
        $concerts = $organizer->concerts()->latest('id')->with('gateStaff:id')->get();

        return Inertia::render('organizer/Staff', [
            'concerts' => $concerts->map->only('id', 'title'),
            'staff' => $organizer->users()->wherePivot('role', OrganizerRole::Gate->value)->get()
                ->map(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'concertIds' => $concerts->filter(fn ($c) => $c->gateStaff->contains($u->id))->pluck('id')->values(),
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $organizer = $this->organizer($request);
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:255']);
        $email = Str::lower($data['email']);

        $user = User::firstOrCreate(['email' => $email], ['name' => $data['name'], 'password' => Str::random(40)]);
        if ($organizer->users()->whereKey($user->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'Akun ini sudah menjadi anggota.']);
        }
        $organizer->users()->attach($user->id, ['role' => OrganizerRole::Gate->value]);

        // Akun baru membuat password sendiri lewat link di email
        if ($user->wasRecentlyCreated) {
            Password::sendResetLink(['email' => $email]);
        }

        return back()->with('status', $user->wasRecentlyCreated
            ? 'Petugas diundang. Link buat password sudah dikirim ke emailnya.'
            : 'Petugas ditambahkan. Dia bisa masuk dengan akunnya yang sudah ada.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $organizer = $this->organizer($request);
        $this->assertGateStaff($organizer, $user);
        $data = $request->validate(['concert_ids' => 'present|array', 'concert_ids.*' => 'integer']);

        DB::transaction(function () use ($organizer, $user, $data) {
            foreach ($organizer->concerts()->get() as $concert) {
                in_array($concert->id, $data['concert_ids'])
                    ? $concert->gateStaff()->syncWithoutDetaching([$user->id])
                    : $concert->gateStaff()->detach($user->id);
            }
        });

        return back()->with('status', 'Tugas disimpan.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $organizer = $this->organizer($request);
        $this->assertGateStaff($organizer, $user);

        DB::transaction(function () use ($organizer, $user) {
            $organizer->concerts()->get()->each(fn ($c) => $c->gateStaff()->detach($user->id));
            $organizer->users()->detach($user->id);
        });

        return back()->with('status', 'Petugas dihapus.');
    }

    private function organizer(Request $request): Organizer
    {
        $organizer = $request->user()->managedOrganizer();
        abort_unless($organizer, 404);
        Gate::authorize('update', $organizer);

        return $organizer;
    }

    private function assertGateStaff(Organizer $organizer, User $user): void
    {
        abort_unless($organizer->users()->whereKey($user->id)->wherePivot('role', OrganizerRole::Gate->value)->exists(), 404);
    }
}
