<?php

namespace App\Http\Controllers\Organizer;

use App\Enums\OrganizerRole;
use App\Http\Controllers\Controller;
use App\Models\Organizer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RegistrationController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $organizer = $request->user()->managedOrganizer();

        return $organizer
            ? Inertia::render('organizer/Status', ['organizer' => ['name' => $organizer->name, 'status' => $organizer->status]])
            : redirect()->route('organizer.register');
    }

    public function create(Request $request): Response|RedirectResponse
    {
        return $request->user()->managedOrganizer()
            ? redirect()->route('organizer.show')
            : Inertia::render('organizer/Register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'pic_name' => 'required|string|max:100',
            'contact_email' => 'required|email|max:255',
            'contact_phone' => ['required', 'regex:/^(\+62|62|0)8\d{7,12}$/'],
            'agree' => 'accepted',
        ]);

        DB::transaction(function () use ($request, $data) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id); // cegah daftar dobel
            if ($user->managedOrganizer()) {
                return;
            }

            $base = Str::slug($data['name']) ?: 'penyelenggara';
            $slug = Organizer::where('slug', $base)->exists() ? $base.'-'.Str::lower(Str::random(5)) : $base;

            $organizer = new Organizer(['slug' => $slug] + collect($data)->except('agree')->all());
            $organizer->forceFill(['status' => 'pending', 'terms_accepted_at' => now()])->save();
            $organizer->users()->attach($user->id, ['role' => OrganizerRole::Admin->value]);
        });

        return redirect()->route('organizer.show');
    }
}
