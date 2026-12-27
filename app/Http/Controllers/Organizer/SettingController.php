<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Organizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function edit(Request $request): Response
    {
        $organizer = $this->organizer($request);

        return Inertia::render('organizer/Settings', [
            'organizer' => $organizer->only('name', 'pic_name', 'contact_email', 'contact_phone'),
            // Hanya status terisi, key-nya tidak pernah dikirim ke browser
            'hasServerKey' => filled($organizer->getRawOriginal('midtrans_server_key')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $organizer = $this->organizer($request);

        $data = $request->validate([
            'pic_name' => 'required|string|max:100',
            'contact_email' => 'required|email|max:255',
            'contact_phone' => ['required', 'regex:/^(\+62|62|0)8\d{7,12}$/'],
            'midtrans_server_key' => 'nullable|string|max:255',
        ]);

        if (blank($data['midtrans_server_key'] ?? null)) {
            unset($data['midtrans_server_key']); // kosong = pakai yang lama
        }

        $organizer->update($data);

        return back()->with('status', 'Pengaturan disimpan.');
    }

    private function organizer(Request $request): Organizer
    {
        $organizer = $request->user()->managedOrganizer();
        abort_unless($organizer, 404);
        Gate::authorize('update', $organizer);

        return $organizer;
    }
}
