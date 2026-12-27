<?php

namespace App\Http\Controllers\Organizer;

use App\Actions\GenerateSeats;
use App\Enums\CategoryType;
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

class CategoryController extends Controller
{
    public function store(Request $request, Concert $concert, GenerateSeats $generator): RedirectResponse
    {
        $this->authorizeEdit($concert);
        $type = $request->validate(['type' => 'sometimes|in:seated,standing'])['type'] ?? 'standing';
        $data = $this->rules($request, $type === 'seated');

        DB::transaction(function () use ($concert, $data, $type, $generator) {
            $category = $concert->categories()->create([
                'name' => $data['name'], 'price' => $data['price'], 'type' => $type, 'quota' => $data['quota'] ?? 0,
            ]);
            if ($type === 'seated') {
                $generator->handle($category, (int) $data['rows'], (int) $data['per_row']);
            }
        });

        return back()->with('status', 'Kategori ditambahkan.');
    }

    public function update(Request $request, Concert $concert, TicketCategory $category, GenerateSeats $generator): RedirectResponse
    {
        $this->authorizeEdit($concert);
        $seated = $category->type === CategoryType::Seated;
        $data = $this->rules($request, $seated);

        DB::transaction(function () use ($category, $data, $seated, $generator) {
            $locked = TicketCategory::lockForUpdate()->findOrFail($category->id);
            if ($seated) {
                $locked->update(['name' => $data['name'], 'price' => $data['price']]);
                $generator->handle($locked, (int) $data['rows'], (int) $data['per_row']);

                return;
            }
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

    private function rules(Request $request, bool $seated): array
    {
        return $request->validate([
            'name' => 'required|string|max:50',
            'price' => 'required|integer|min:1000|max:100000000',
        ] + ($seated
            ? ['rows' => 'required|integer|min:1|max:26', 'per_row' => 'required|integer|min:1|max:20']
            : ['quota' => 'required|integer|min:1|max:100000']));
    }
}
