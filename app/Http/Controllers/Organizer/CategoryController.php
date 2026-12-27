<?php

namespace App\Http\Controllers\Organizer;

use App\Enums\ConcertStatus;
use App\Http\Controllers\Controller;
use App\Models\Concert;
use App\Models\OrderItem;
use App\Models\TicketCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

// Kategori berkursi menyusul bersama denah kursi (F06)
class CategoryController extends Controller
{
    public function store(Request $request, Concert $concert): RedirectResponse
    {
        $this->authorizeEdit($concert);
        $concert->categories()->create($this->rules($request) + ['type' => 'standing']);

        return back()->with('status', 'Kategori ditambahkan.');
    }

    public function update(Request $request, Concert $concert, TicketCategory $category): RedirectResponse
    {
        $this->authorizeEdit($concert);
        $data = $this->rules($request);

        DB::transaction(function () use ($category, $data) {
            $locked = TicketCategory::lockForUpdate()->findOrFail($category->id);
            if ($data['quota'] < $locked->reserved + $locked->sold) {
                throw ValidationException::withMessages(['quota' => 'Kuota tidak boleh di bawah tiket yang sudah ditahan atau terjual.']);
            }
            $locked->update($data);
        });

        return back()->with('status', 'Kategori disimpan.');
    }

    public function destroy(Concert $concert, TicketCategory $category): RedirectResponse
    {
        $this->authorizeEdit($concert);

        if (OrderItem::where('ticket_category_id', $category->id)->exists()) {
            throw ValidationException::withMessages(['category' => 'Kategori yang sudah dipesan tidak bisa dihapus.']);
        }
        if ($concert->status === ConcertStatus::Published && $concert->categories()->count() === 1) {
            throw ValidationException::withMessages(['category' => 'Konser terbit harus punya minimal satu kategori.']);
        }
        $category->delete();

        return back()->with('status', 'Kategori dihapus.');
    }

    private function authorizeEdit(Concert $concert): void
    {
        Gate::authorize('manage', $concert);
        abort_if($concert->status === ConcertStatus::Cancelled, 403);
    }

    private function rules(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:50',
            'price' => 'required|integer|min:1000|max:100000000',
            'quota' => 'required|integer|min:1|max:100000',
        ]);
    }
}
