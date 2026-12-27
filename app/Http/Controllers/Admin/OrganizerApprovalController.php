<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrganizerStatus;
use App\Http\Controllers\Controller;
use App\Models\Organizer;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class OrganizerApprovalController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/Organizers', [
            'organizers' => Organizer::latest('id')
                ->paginate(20, ['id', 'name', 'pic_name', 'contact_email', 'contact_phone', 'status']),
        ]);
    }

    public function approve(Organizer $organizer): RedirectResponse
    {
        $organizer->forceFill(['status' => OrganizerStatus::Active])->save();

        return back()->with('status', "{$organizer->name} disetujui.");
    }

    public function disable(Organizer $organizer): RedirectResponse
    {
        $organizer->forceFill(['status' => OrganizerStatus::Disabled])->save();

        return back()->with('status', "{$organizer->name} dinonaktifkan.");
    }
}
